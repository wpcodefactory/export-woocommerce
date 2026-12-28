<?php
/**
 * Export WooCommerce - Import Products Class
 *
 * @version 3.0.0
 * @since   2.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Export\Import
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Export_Import_Products' ) ) :

	/**
	 * Alg_WC_Export_Import_Products class.
	 *
	 * @version 3.0.0
	 * @since   2.0.0
	 */
	class Alg_WC_Export_Import_Products {

		/**
		 * Matched columns: field ID => column number, starting from 1.
		 *
		 * @since 2.0.0
		 *
		 * @var array
		 */
		public $matched_column = array();

		/**
		 * Constructor.
		 *
		 * @version 3.0.0
		 * @since   2.0.0
		 *
		 * @todo (dev) Add more import tools, e.g., customers?
		 */
		public function __construct() {
			add_action( 'woocommerce_settings_tabs_alg_wc_export', array( $this, 'settings_tab' ) );
			add_action( 'woocommerce_update_options_alg_wc_export', array( $this, 'update_settings' ) );
			add_action( 'admin_notices', array( $this, 'general_admin_notice' ) );
		}

		/**
		 * Get the transient name of the current user.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $name Name: `file` or `result`.
		 *
		 * @return string
		 */
		public function get_transient_name( $name ) {
			return 'alg_wc_export_import_' . $name . '_' . get_current_user_id();
		}

		/**
		 * Settings tab.
		 *
		 * @version 3.0.0
		 * @since   2.0.0
		 */
		public function settings_tab() {
			global $current_section;
			if ( 'import' !== $current_section ) {
				return;
			}

			$GLOBALS['hide_save_button'] = 1;

			$data    = ( isset( $_GET['uploaded_tmp'] ) ? $this->read_file() : false ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$is_file = ( $data && ! empty( $data['heads'] ) );

			echo '<div class="alg-wc-export"><div class="alg-wc-export-main"><div class="alg-wc-export-card">';
			woocommerce_admin_fields( $is_file ? $this->get_match_fields( $data ) : $this->get_settings() );
			if ( ! $is_file ) {
				?>
				<table class="form-table">
				<tbody>
				<tr valign="top">
					<th scope="row" class="titledesc">
						<label for="alg_export_upload_import_file"><?php esc_html_e( 'Select File', 'export-woocommerce' ); ?></label>
					</th>
					<td class="forminp forminp-text">
						<input type="file" id="alg_export_upload_import_file" name="alg_export_upload_import_file" accept=".csv, .xml">
					</td>
				</tr>
				</tbody>
				</table>
				<?php
			}
			echo '</div>';
			$button = ( $is_file ? __( 'Run Import', 'export-woocommerce' ) : __( 'Upload File', 'export-woocommerce' ) );
			?>
			<p class="submit">
				<button name="save" class="button-primary" type="submit" value="<?php echo esc_attr( $button ); ?>"><?php echo esc_html( $button ); ?></button>
				<?php if ( $is_file ) : ?>
					<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=alg_wc_export&section=import' ) ); ?>"><?php esc_html_e( 'Use another file', 'export-woocommerce' ); ?></a>
				<?php endif; ?>
				<input type="hidden" name="alg_export_upload_actioned" id="alg_export_upload_actioned" value="<?php echo ( $is_file ? 'run_import' : 'upload' ); ?>">
			</p>
			<?php
			echo '</div></div>';
		}

		/**
		 * Update settings. WooCommerce has checked the nonce and the capability.
		 *
		 * @version 3.0.0
		 * @since   2.0.0
		 */
		public function update_settings() {
			global $current_section;
			if ( 'import' !== $current_section ) {
				return;
			}

			$url    = admin_url( 'admin.php?page=wc-settings&tab=alg_wc_export&section=import' );
			$action = ( isset( $_POST['alg_export_upload_actioned'] ) ? sanitize_text_field( wp_unslash( $_POST['alg_export_upload_actioned'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

			if ( 'run_import' === $action ) {
				set_transient( $this->get_transient_name( 'result' ), $this->run_import(), HOUR_IN_SECONDS );
				$this->delete_file();
				wp_safe_redirect( $url . '&import_done=1' );
				exit;
			}

			$error = $this->save_file();
			if ( '' !== $error ) {
				set_transient( $this->get_transient_name( 'result' ), array( 'error' => $error ), HOUR_IN_SECONDS );
				wp_safe_redirect( $url . '&import_done=1' );
				exit;
			}
			wp_safe_redirect( $url . '&uploaded_tmp=1' );
			exit;
		}

		/**
		 * Get settings.
		 *
		 * @version 3.0.0
		 * @since   2.0.0
		 *
		 * @return array
		 */
		public function get_settings() {
			$settings = array(
				array(
					'title' => __( 'Import Products', 'export-woocommerce' ),
					'type'  => 'title',
					'id'    => 'alg_wc_export_import_options',
					'desc'  => __( 'Add or update products with a CSV or XML file. The easiest way: export your products, change the file, and upload it here.', 'export-woocommerce' ) . ' ' .
						__( 'Orders and customers cannot be imported.', 'export-woocommerce' ),
				),
				array(
					'type' => 'sectionend',
					'id'   => 'alg_wc_export_import_section_end',
				),
			);

			/**
			 * Filters the settings of the import section.
			 *
			 * @since 2.0.0
			 *
			 * @param array $settings Settings.
			 */
			return apply_filters( 'alg_wc_export_import_settings', $settings );
		}

		/**
		 * Get match fields.
		 *
		 * @version 3.0.0
		 * @since   2.0.0
		 *
		 * @param array $data File data, see `read_file()`.
		 *
		 * @return array
		 */
		public function get_match_fields( $data ) {
			$rows     = count( $data['rows'] );
			$settings = array(
				array(
					'title' => __( 'Import Products', 'export-woocommerce' ),
					'type'  => 'title',
					'id'    => 'alg_wc_export_import_options',
					'desc'  => sprintf(
						/* translators: %s: Number of rows. */
						_n( 'The file has %s row.', 'The file has %s rows.', $rows, 'export-woocommerce' ),
						number_format_i18n( $rows )
					) . ' ' .
						__( 'Choose the column of the file for each product field. Fields without a column, and empty cells, are left as they are.', 'export-woocommerce' ) . ' ' .
						__( 'An import cannot be undone, so make a backup first.', 'export-woocommerce' ),
				),
				array(
					'title'   => __( 'Products that are already in the store', 'export-woocommerce' ),
					'desc'    => __( 'Found by SKU, or by product ID when the row has no SKU or its SKU is not used yet.', 'export-woocommerce' ),
					'id'      => 'alg_wc_export_import_existing',
					'type'    => 'select',
					'default' => 'update',
					'options' => array(
						'update' => __( 'Update them', 'export-woocommerce' ),
						'skip'   => __( 'Skip them', 'export-woocommerce' ),
						'copy'   => __( 'Add every row as a new product', 'export-woocommerce' ),
					),
				),
			);

			$heads   = array_merge( array( __( 'Choose field from imported file', 'export-woocommerce' ) ), $data['heads'] );
			$fields  = alg_wc_export()->fields_helper->get_product_export_fields();
			$titles  = (array) get_option( 'alg_export_products_fields_titles', array() );
			$allowed = alg_wc_export()->fields_helper->get_product_export_import_fields_ids();
			foreach ( $fields as $field_id => $title ) {
				if ( in_array( $field_id, $allowed, true ) ) {
					$settings[] = array(
						'title'   => $title,
						'type'    => 'select',
						'id'      => 'alg_wc_export_import_options_' . $field_id,
						'default' => $this->get_default_column( $data['heads'], array( $title, $titles[ $field_id ] ?? '', $field_id, str_replace( 'product-', '', $field_id ) ) ),
						'options' => $heads,
					);
				}
			}

			$settings[] = array(
				'type' => 'sectionend',
				'id'   => 'alg_wc_export_import_section_end',
			);

			/**
			 * Filters the fields of the second import step.
			 *
			 * @since 2.0.0
			 *
			 * @param array $settings Settings.
			 */
			return apply_filters( 'alg_wc_export_import_match_fields', $settings );
		}

		/**
		 * Find the column of a field.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array $heads Column titles.
		 * @param array $names Names of the field.
		 *
		 * @return int Column number, zero for none.
		 */
		public function get_default_column( $heads, $names ) {
			$heads = array_map( 'sanitize_title', $heads );
			foreach ( $names as $name ) {
				$name  = sanitize_title( $name );
				$index = ( '' !== $name ? array_search( $name, $heads, true ) : false );
				if ( false !== $index ) {
					return $index + 1;
				}
			}
			return 0;
		}

		/**
		 * Keep the uploaded file until the import runs.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return string Error, empty if all is well.
		 */
		public function save_file() {
			// phpcs:disable WordPress.Security.NonceVerification.Missing -- See `update_settings()`.
			if (
				empty( $_FILES['alg_export_upload_import_file']['name'] ) ||
				empty( $_FILES['alg_export_upload_import_file']['tmp_name'] ) ||
				! is_uploaded_file( $_FILES['alg_export_upload_import_file']['tmp_name'] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			) {
				return __( 'Please select a file.', 'export-woocommerce' );
			}

			$type = strtolower( pathinfo( sanitize_file_name( wp_unslash( $_FILES['alg_export_upload_import_file']['name'] ) ), PATHINFO_EXTENSION ) );
			if ( ! in_array( $type, array( 'csv', 'xml' ), true ) ) {
				return __( 'Please select a CSV or XML file.', 'export-woocommerce' );
			}

			$this->delete_file();
			$file = Alg_WC_Export_Job::get_path( strtolower( wp_generate_password( 40, false ) ), 'upload' );
			if ( ! move_uploaded_file( $_FILES['alg_export_upload_import_file']['tmp_name'], $file ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, Generic.PHP.ForbiddenFunctions.Found
				return __( 'The file could not be saved.', 'export-woocommerce' );
			}
			// phpcs:enable WordPress.Security.NonceVerification.Missing

			set_transient(
				$this->get_transient_name( 'file' ),
				array(
					'file' => $file,
					'type' => $type,
				),
				DAY_IN_SECONDS
			);
			$data = $this->read_file();
			if ( ! $data || empty( $data['rows'] ) ) {
				$this->delete_file();
				return __( 'No rows were found in the file.', 'export-woocommerce' );
			}
			return '';
		}

		/**
		 * Delete the uploaded file.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function delete_file() {
			$upload = get_transient( $this->get_transient_name( 'file' ) );
			if ( ! empty( $upload['file'] ) ) {
				wp_delete_file( $upload['file'] );
			}
			delete_transient( $this->get_transient_name( 'file' ) );
		}

		/**
		 * Read the uploaded file.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return array|false `heads` and `rows`.
		 */
		public function read_file() {
			$upload = get_transient( $this->get_transient_name( 'file' ) );
			if ( empty( $upload['file'] ) || ! is_file( $upload['file'] ) ) {
				return false;
			}
			$content = file_get_contents( $upload['file'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			return ( 'xml' === $upload['type'] ? $this->read_xml( $content ) : $this->read_csv( $content ) );
		}

		/**
		 * Read CSV. The separator is found by the first line.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $content Content of the file.
		 *
		 * @return array
		 */
		public function read_csv( $content ) {
			$content = str_replace( Alg_WC_Export_File::BOM, '', $content );
			if ( function_exists( 'mb_check_encoding' ) && ! mb_check_encoding( $content, 'UTF-8' ) ) {
				$content = mb_convert_encoding( $content, 'UTF-8', 'Windows-1252' ); // Saved by an older Excel.
			}

			$file = fopen( 'php://temp', 'r+' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
			fwrite( $file, $content ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite

			$separator = ',';
			$most      = 0;
			foreach ( array( ',', ';', "\t", '|', (string) get_option( 'alg_export_csv_separator', ',' ) ) as $try ) {
				if ( 1 === strlen( $try ) ) {
					rewind( $file );
					$columns = count( (array) fgetcsv( $file, 0, $try, '"', '' ) );
					if ( $columns > $most ) {
						$most      = $columns;
						$separator = $try;
					}
				}
			}

			rewind( $file );
			$heads = array();
			$rows  = array();
			while ( false !== ( $line = fgetcsv( $file, 0, $separator, '"', '' ) ) ) { // phpcs:ignore Generic.CodeAnalysis.AssignmentInCondition.FoundInWhileCondition
				if ( array( null ) === $line ) {
					continue;
				}
				if ( empty( $heads ) ) {
					$heads = array_map( 'trim', $line );
				} else {
					$rows[] = array_map( array( $this, 'unescape_formula' ), $line );
				}
			}
			fclose( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

			return array(
				'heads' => $heads,
				'rows'  => $rows,
			);
		}

		/**
		 * Remove the mark that the export puts before a text that looks like a formula.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string|null $value Value.
		 *
		 * @return string
		 */
		public function unescape_formula( $value ) {
			$value = (string) $value;
			return ( preg_match( "/^'[=+\-@\t\r]/", $value ) ? substr( $value, 1 ) : $value );
		}

		/**
		 * Read XML.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $content Content of the file.
		 *
		 * @return array|false
		 */
		public function read_xml( $content ) {
			$errors = libxml_use_internal_errors( true );
			$xml    = simplexml_load_string( $content, 'SimpleXMLElement', LIBXML_NONET );
			libxml_clear_errors();
			libxml_use_internal_errors( $errors );
			if ( ! $xml ) {
				return false;
			}

			$heads = array();
			$items = array();
			foreach ( $xml->item as $element ) {
				$item = array();
				foreach ( $element->children() as $name => $value ) {
					$item[ $name ]  = (string) $value;
					$heads[ $name ] = $name;
				}
				$items[] = $item;
			}

			$heads = array_values( $heads );
			$rows  = array();
			foreach ( $items as $item ) {
				$row = array();
				foreach ( $heads as $name ) {
					$row[] = ( $item[ $name ] ?? '' );
				}
				$rows[] = $row;
			}
			return array(
				'heads' => $heads,
				'rows'  => $rows,
			);
		}

		/**
		 * Run the import.
		 *
		 * @version 3.0.0
		 * @since   2.0.0
		 *
		 * @return array Result: `added`, `updated`, `unchanged`, `skipped` and `reasons`, or `error`.
		 */
		public function run_import() {
			$data = $this->read_file();
			if ( ! $data ) {
				return array( 'error' => __( 'The uploaded file was not found. Please upload it again.', 'export-woocommerce' ) );
			}

			// phpcs:disable WordPress.Security.NonceVerification.Missing -- See `update_settings()`.
			foreach ( alg_wc_export()->fields_helper->get_product_export_import_fields_ids() as $field_id ) {
				$column = absint( $_POST[ 'alg_wc_export_import_options_' . $field_id ] ?? 0 );
				if ( $column > 0 ) {
					$this->matched_column[ $field_id ] = $column;
				}
			}
			$existing = ( isset( $_POST['alg_wc_export_import_existing'] ) ? sanitize_key( $_POST['alg_wc_export_import_existing'] ) : 'update' );
			// phpcs:enable WordPress.Security.NonceVerification.Missing

			if ( empty( $this->matched_column ) ) {
				return array( 'error' => __( 'Nothing was imported: no column of the file was chosen for a product field.', 'export-woocommerce' ) );
			}

			wc_set_time_limit( 0 );

			$result = array(
				'added'     => 0,
				'updated'   => 0,
				'unchanged' => 0,
				'skipped'   => 0,
				'reasons'   => array(),
			);
			foreach ( $data['rows'] as $i => $line ) {
				$values = array();
				foreach ( $this->matched_column as $field_id => $column ) {
					$value = (string) ( $line[ $column - 1 ] ?? '' );
					if ( '' !== trim( $value ) ) {
						$values[ $field_id ] = ( false === strpos( $field_id, 'description' ) ? trim( $value ) : $value );
					}
				}

				$status = $this->import_product( $values, $existing );
				if ( is_wp_error( $status ) ) {
					++$result['skipped'];
					if ( count( $result['reasons'] ) < 10 ) {
						/* translators: %1$s: Row number, %2$s: Reason. */
						$result['reasons'][] = sprintf( __( 'Row %1$s: %2$s', 'export-woocommerce' ), $i + 2, $status->get_error_message() );
					}
				} else {
					++$result[ $status ];
				}
			}
			return $result;
		}

		/**
		 * Find the product of a row.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array $values Values.
		 *
		 * @return WC_Product|false
		 */
		public function find_product( $values ) {
			$sku = ( $values['product-sku'] ?? '' );
			if ( '' !== $sku ) {
				$product_id = wc_get_product_id_by_sku( $sku );
				if ( $product_id ) {
					return wc_get_product( $product_id );
				}
			}

			$id      = absint( $values['product-id'] ?? 0 );
			$product = ( $id ? wc_get_product( $id ) : false );

			// The same number in another store is another product: do not overwrite a product that has its own SKU and its own name.
			if (
				$product && '' !== $sku && '' !== (string) $product->get_sku() &&
				isset( $values['product-name'] ) && $values['product-name'] !== $product->get_name()
			) {
				return false;
			}
			return $product;
		}

		/**
		 * Add or update a product.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array  $values   Field ID => value, without empty values.
		 * @param string $existing What to do with products that are already in the store: `update`, `skip` or `copy`.
		 *
		 * @return string|WP_Error `added`, `updated` or `unchanged`.
		 */
		public function import_product( $values, $existing ) {
			if ( empty( $values ) ) {
				return new WP_Error( 'empty', __( 'the row is empty.', 'export-woocommerce' ) );
			}

			$product = ( 'copy' !== $existing ? $this->find_product( $values ) : false );
			$is_new  = ! $product;
			if ( $product && 'skip' === $existing ) {
				return new WP_Error( 'exists', __( 'the product is already in the store.', 'export-woocommerce' ) );
			}

			if ( $is_new ) {
				$type = strtolower( $values['product-type'] ?? 'simple' );
				if ( 'variation' === $type ) {
					return new WP_Error( 'variation', __( 'a new variation cannot be added, only updated.', 'export-woocommerce' ) );
				}
				if ( ! isset( $values['product-name'] ) ) {
					return new WP_Error( 'name', __( 'a new product needs a name.', 'export-woocommerce' ) );
				}
				$class   = WC_Product_Factory::get_classname_from_product_type( $type );
				$class   = ( $class && class_exists( $class ) ? $class : 'WC_Product_Simple' );
				$product = new $class();
				$product->set_status( 'publish' );
				if ( 'copy' === $existing && isset( $values['product-sku'] ) ) {
					$values['product-sku'] = wc_product_generate_unique_sku( 0, $values['product-sku'] );
				}
			}

			try {
				$this->set_values( $product, $values, $is_new );
				if ( ! $is_new && empty( $product->get_changes() ) ) {
					return 'unchanged';
				}
				if ( ! $product->save() ) {
					return new WP_Error( 'save', __( 'the product could not be saved.', 'export-woocommerce' ) );
				}
			} catch ( Exception $e ) {
				return new WP_Error( 'save', $e->getMessage() );
			}
			return ( $is_new ? 'added' : 'updated' );
		}

		/**
		 * Set the values of a product.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param WC_Product $product Product.
		 * @param array      $values  Values.
		 * @param bool       $is_new  Whether the product is new.
		 */
		public function set_values( $product, $values, $is_new ) {
			$is_variation = $product->is_type( 'variation' );
			$is_parent    = ( $product->is_type( 'variable' ) || $product->is_type( 'grouped' ) );

			// Texts.
			if ( isset( $values['product-name'] ) && ! $is_variation ) {
				$product->set_name( $this->get_text( trim( $values['product-name'] ), $product->get_name( 'edit' ) ) );
			}
			if ( isset( $values['product-description'] ) ) {
				$product->set_description( $this->get_text( $values['product-description'], $product->get_description( 'edit' ) ) );
			}
			if ( isset( $values['product-short-description'] ) && ! $is_variation ) {
				$product->set_short_description( $this->get_text( $values['product-short-description'], $product->get_short_description( 'edit' ) ) );
			}
			if ( isset( $values['product-sku'] ) && $values['product-sku'] !== $product->get_sku( 'edit' ) ) {
				$product->set_sku( wc_clean( $values['product-sku'] ) );
			}

			// Fields with a fixed list of values.
			if ( isset( $values['product-status'] ) && array_key_exists( $values['product-status'], get_post_statuses() ) ) {
				$product->set_status( $values['product-status'] );
			}
			if ( isset( $values['product-visibility'] ) && ! $is_variation && array_key_exists( $values['product-visibility'], wc_get_product_visibility_options() ) ) {
				$product->set_catalog_visibility( $values['product-visibility'] );
			}
			if ( isset( $values['product-backorders'] ) && in_array( $values['product-backorders'], array( 'yes', 'no', 'notify' ), true ) ) {
				$product->set_backorders( $values['product-backorders'] );
			}

			// Prices: the cells of variable and grouped products have the prices of their children.
			if ( ! $is_parent ) {
				$regular = $this->get_number( $values['product-regular-price'] ?? ( isset( $values['product-sale-price'] ) ? '' : ( $values['product-price'] ?? '' ) ) );
				$sale    = $this->get_number( $values['product-sale-price'] ?? '' );
				if ( '' !== $regular && ( isset( $values['product-regular-price'] ) || ! $product->is_on_sale( 'edit' ) ) ) {
					$product->set_regular_price( $regular );
				}
				if ( '' !== $sale ) {
					$product->set_sale_price( $sale );
				}
			}

			// Stock.
			$manage_stock = ( isset( $values['product-manage-stock'] ) ? $this->get_bool( $values['product-manage-stock'] ) : null );
			$quantity     = $this->get_number( $values['product-stock-quantity'] ?? ( $values['product-stock'] ?? '' ) );
			if ( null !== $manage_stock ) {
				$product->set_manage_stock( $manage_stock );
			}
			if ( '' !== $quantity && ! $is_parent && false !== $manage_stock ) {
				$product->set_manage_stock( true );
				$product->set_stock_quantity( $quantity );
			}
			if ( isset( $values['product-stock-status'] ) && array_key_exists( $values['product-stock-status'], wc_get_product_stock_status_options() ) ) {
				$product->set_stock_status( $values['product-stock-status'] );
			}

			// Sizes.
			foreach ( array( 'width', 'length', 'height', 'weight' ) as $size ) {
				$number = $this->get_number( $values[ 'product-' . $size ] ?? '' );
				if ( '' !== $number ) {
					$product->{'set_' . $size}( $number );
				}
			}

			// Yes or no.
			foreach (
				array(
					'product-downloadable'      => 'set_downloadable',
					'product-virtual'           => 'set_virtual',
					'product-sold-individually' => 'set_sold_individually',
					'product-featured'          => 'set_featured',
				) as $field_id => $method
			) {
				$value = ( isset( $values[ $field_id ] ) ? $this->get_bool( $values[ $field_id ] ) : null );
				if ( null !== $value && ( ! $is_variation || in_array( $field_id, array( 'product-downloadable', 'product-virtual' ), true ) ) ) {
					$product->$method( $value );
				}
			}

			// Grouped products: the first SKU of the cell is the product itself.
			if ( isset( $values['product-group-sku'] ) && $product->is_type( 'grouped' ) ) {
				$skus     = array_slice( explode( get_option( 'alg_export_csv_separator_2_products', '/' ), $values['product-group-sku'] ), 1 );
				$children = array_filter( array_map( 'wc_get_product_id_by_sku', array_diff( $skus, array( '-', '' ) ) ) );
				if ( ! empty( $children ) ) {
					$product->set_children( $children );
				}
			}

			// Images.
			if ( isset( $values['product-image-url'] ) ) {
				$image_id = $this->get_image_id( $values['product-image-url'], $product, $is_new );
				if ( $image_id && (int) $product->get_image_id( 'edit' ) !== $image_id ) {
					$product->set_image_id( $image_id );
				}
			}
			if ( isset( $values['product-gallery-image-url'] ) && ! $is_variation ) {
				$image_ids = array();
				foreach ( array_filter( array_map( 'trim', explode( ';', $values['product-gallery-image-url'] ) ) ) as $url ) {
					$image_ids[] = $this->get_image_id( $url, $product, $is_new );
				}
				$image_ids = array_filter( $image_ids );
				if ( ! empty( $image_ids ) ) {
					$product->set_gallery_image_ids( $image_ids );
				}
			}
		}

		/**
		 * Get a text. Users who may save any HTML in WordPress may also import it.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $value   Value.
		 * @param string $current Current text of the product.
		 *
		 * @return string
		 */
		public function get_text( $value, $current ) {
			// Files without "Keep Commas" have no commas: such a file must not remove them from the product.
			if (
				false === strpos( $value, ',' ) &&
				false !== strpos( $current, ',' ) &&
				preg_replace( '/[\s,]+/', '', $current ) === preg_replace( '/\s+/', '', $value )
			) {
				return $current;
			}
			return ( current_user_can( 'unfiltered_html' ) ? $value : wp_kses_post( $value ) );
		}

		/**
		 * Get a number. A cell with something else gives an empty text, and the field is left as it is.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $value Value.
		 *
		 * @return string
		 */
		public function get_number( $value ) {
			$value = trim( (string) $value );
			if ( preg_match( '/^-?\d+,\d+$/', $value ) ) {
				$value = str_replace( ',', '.', $value );
			}
			return ( is_numeric( $value ) ? $value : '' );
		}

		/**
		 * Get yes or no.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $value Value.
		 *
		 * @return bool|null Null when it is neither.
		 */
		public function get_bool( $value ) {
			$value = strtolower( $value );
			if ( in_array( $value, array( '1', 'yes', 'true' ), true ) ) {
				return true;
			}
			return ( in_array( $value, array( '0', 'no', 'false', '-' ), true ) ? false : null );
		}

		/**
		 * Get an image of the media library. An image of another site is downloaded.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string     $url     Image address.
		 * @param WC_Product $product Product.
		 * @param bool       $is_new  Whether the product is new.
		 *
		 * @return int Zero if there is no such image.
		 */
		public function get_image_id( $url, $product, $is_new ) {
			$image_id = attachment_url_to_postid( $url );
			if ( $image_id ) {
				return $image_id;
			}

			// Imported before?
			$found = get_posts(
				array(
					'post_type'   => 'attachment',
					'post_status' => 'inherit',
					'numberposts' => 1,
					'fields'      => 'ids',
					'meta_key'    => '_alg_wc_export_source_url', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'meta_value'  => $url, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				)
			);
			if ( ! empty( $found ) ) {
				return (int) $found[0];
			}

			if ( ! wp_http_validate_url( $url ) || ! current_user_can( 'upload_files' ) ) {
				return 0;
			}
			$upload = wc_rest_upload_image_from_url( $url );
			if ( is_wp_error( $upload ) ) {
				return 0;
			}
			$image_id = wc_rest_set_uploaded_image_as_attachment( $upload, ( $is_new ? 0 : $product->get_id() ) );
			if ( ! $image_id ) {
				return 0;
			}
			update_post_meta( $image_id, '_alg_wc_export_source_url', $url );
			return (int) $image_id;
		}

		/**
		 * The result of the import.
		 *
		 * @version 3.0.0
		 * @since   2.0.0
		 */
		public function general_admin_notice() {
			$result = ( isset( $_GET['import_done'] ) ? get_transient( $this->get_transient_name( 'result' ) ) : false ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( empty( $result ) ) {
				return;
			}
			delete_transient( $this->get_transient_name( 'result' ) );

			if ( isset( $result['error'] ) ) {
				echo '<div class="notice notice-error is-dismissible"><p>' . esc_html( $result['error'] ) . '</p></div>';
				return;
			}

			$is_done = ( $result['added'] + $result['updated'] + $result['unchanged'] > 0 );
			echo '<div class="notice notice-' . ( $is_done ? 'success' : 'warning' ) . ' is-dismissible"><p><strong>' .
				esc_html( $is_done ? __( 'Import done.', 'export-woocommerce' ) : __( 'Nothing was imported.', 'export-woocommerce' ) ) .
			'</strong> ' .
				esc_html(
					sprintf(
						/* translators: %1$s: Number of added products, %2$s: Number of updated products, %3$s: Number of products without changes, %4$s: Number of skipped rows. */
						__( 'Added: %1$s. Updated: %2$s. No changes: %3$s. Skipped: %4$s.', 'export-woocommerce' ),
						number_format_i18n( $result['added'] ),
						number_format_i18n( $result['updated'] ),
						number_format_i18n( $result['unchanged'] ),
						number_format_i18n( $result['skipped'] )
					)
				) .
			'</p>';
			if ( ! empty( $result['reasons'] ) ) {
				echo '<p>' . wp_kses( implode( '<br>', array_map( 'esc_html', $result['reasons'] ) ), array( 'br' => array() ) ) . '</p>';
			}
			echo '</div>';
		}
	}

endif;

return new Alg_WC_Export_Import_Products();

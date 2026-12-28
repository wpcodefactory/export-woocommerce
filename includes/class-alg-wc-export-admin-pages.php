<?php
/**
 * Export WooCommerce - Admin Pages Class
 *
 * The header bar and scripts of all pages, and the tools page.
 *
 * @version 3.0.0
 * @since   3.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Export
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Export_Admin_Pages' ) ) :

	/**
	 * Alg_WC_Export_Admin_Pages class.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	class Alg_WC_Export_Admin_Pages {

		/**
		 * The page of each export.
		 *
		 * @since 3.0.0
		 *
		 * @var Alg_WC_Export_Tool_Page
		 */
		public $tool_page;

		/**
		 * Constructor.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function __construct() {
			require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-export-tool-page.php';
			$this->tool_page = new Alg_WC_Export_Tool_Page( $this );

			add_action( 'admin_menu', array( $this, 'add_export_tools_page' ), PHP_INT_MAX );
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
			add_action( 'admin_init', array( $this, 'redirect_old_page' ), 0 );
			add_filter( 'admin_body_class', array( $this, 'add_body_class' ) );
		}

		/**
		 * Add a class to the pages that are not settings.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $classes Classes.
		 *
		 * @return string
		 */
		public function add_body_class( $classes ) {
			return $classes . ( $this->is_tools_page() ? ' alg-wc-export-page' : '' );
		}

		/**
		 * Get a value of the address.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $key Key.
		 *
		 * @return string
		 */
		public function get_query_value( $key ) {
			return ( isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}

		/**
		 * Is it a page of the plugin? All of them are on one tab: WPFactory > Export.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return bool
		 */
		public function is_settings_page() {
			return ( is_admin() && 'wc-settings' === $this->get_query_value( 'page' ) && 'alg_wc_export' === $this->get_query_value( 'tab' ) );
		}

		/**
		 * Is it the dashboard, an export or an added page (not settings)?
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return bool
		 */
		public function is_tools_page() {
			return ( $this->is_settings_page() && $this->get_current_tool() === $this->get_query_value( 'section' ) );
		}

		/**
		 * Get the address of a tool.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $tool_id Tool ID, empty for the dashboard.
		 *
		 * @return string
		 */
		public function get_tool_url( $tool_id = '' ) {
			return admin_url( 'admin.php?page=wc-settings&tab=alg_wc_export' . ( '' !== $tool_id ? '&section=' . $tool_id : '' ) );
		}

		/**
		 * Get the address of a settings section.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $section Section ID, empty for the general settings.
		 *
		 * @return string
		 */
		public function get_section_url( $section = '' ) {
			return admin_url( 'admin.php?page=wc-settings&tab=alg_wc_export&section=' . ( '' !== $section ? $section : 'general' ) );
		}

		/**
		 * Enqueue scripts and styles.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function enqueue_scripts() {
			if ( ! $this->is_settings_page() ) {
				return;
			}

			$url     = alg_wc_export()->plugin_url() . '/assets/';
			$path    = alg_wc_export()->plugin_path() . '/assets/';
			$version = alg_wc_export()->version;

			// Date picker, and time picker if the option is on.
			$deps = array( 'jquery', 'jquery-ui-datepicker', 'jquery-ui-sortable' );
			wp_enqueue_style( 'jquery-ui-style', $url . 'css/jquery-ui.css', array(), $version );
			$has_time = ( 'yes' === get_option( 'alg_wc_export_add_timepicker', 'no' ) );
			if ( $has_time ) {
				wp_enqueue_script( 'alg-wc-export-jquery-timepicker-addon', $url . 'js/jquery-ui-timepicker-addon.min.js', $deps, $version, true );
				wp_enqueue_style( 'alg-wc-export-jquery-timepicker-addon-style', $url . 'css/jquery-ui-timepicker-addon.min.css', array(), $version );
				$deps[] = 'alg-wc-export-jquery-timepicker-addon';
			}

			// Caches must not serve an older file, so the version has the time of the file.
			wp_enqueue_style( 'alg-wc-export-admin', $url . 'css/alg-wc-export-admin.css', array(), $version . '.' . filemtime( $path . 'css/alg-wc-export-admin.css' ) );
			wp_enqueue_script( 'alg-wc-export-admin', $url . 'js/alg-wc-export-admin.js', $deps, $version . '.' . filemtime( $path . 'js/alg-wc-export-admin.js' ), true );
			wp_localize_script(
				'alg-wc-export-admin',
				'alg_wc_export_admin',
				array(
					'ajax_url' => admin_url( 'admin-ajax.php' ),
					'nonce'    => wp_create_nonce( 'alg-wc-export-ajax-nonce' ),
					'has_time' => $has_time,
					'steps'    => alg_wc_export_get_flag( 'alg_wc_export_ajax_download' ),
					'text'     => array(
						/* translators: %s: Number. */
						'progress' => __( 'Making the file: %s%. Please keep this page open.', 'export-woocommerce' ),
						'done'     => __( 'The file is ready.', 'export-woocommerce' ),
						'error'    => __( 'Something went wrong. Please try again, or lower "Block Size" in the general settings.', 'export-woocommerce' ),
						'loading'  => __( 'Loading...', 'export-woocommerce' ),
						'unsaved'  => __( 'You changed something. Update the preview, or download: your choices are saved first.', 'export-woocommerce' ),
					),
				)
			);

			/**
			 * Fires after the scripts of the plugin's pages.
			 *
			 * @since 3.0.0
			 */
			do_action( 'alg_wc_export_admin_scripts' );
		}

		/**
		 * The header bar.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array  $tabs    URL => title.
		 * @param string $current URL of the open tab.
		 */
		public function output_header( $tabs, $current ) {
			?>
			<?php // The second class is for the scroll script of the WPFactory admin menu library. ?>
			<div class="alg-wc-export-header wpfam-woocommerce-layout__header">
				<div class="alg-wc-export-header__top">
					<img src="<?php echo esc_url( alg_wc_export()->plugin_url() . '/assets/images/icon.svg' ); ?>" alt="" width="40" height="40">
					<div class="alg-wc-export-header__name">
						<strong><?php esc_html_e( 'Export Products, Orders & Customers for WooCommerce', 'export-woocommerce' ); ?></strong>
						<span>
							<?php
							/* translators: %s: Version number. */
							echo esc_html( sprintf( __( 'Version %s', 'export-woocommerce' ), alg_wc_export()->version ) );
							?>
						</span>
					</div>
					<div class="alg-wc-export-header__links">
						<a href="https://wpfactory.com/docs/export-products-order-customers/" target="_blank"><?php esc_html_e( 'Documentation', 'export-woocommerce' ); ?></a>
						<a href="https://wpfactory.com/contact-us/" target="_blank"><?php esc_html_e( 'Support', 'export-woocommerce' ); ?></a>
					</div>
				</div>
				<nav class="alg-wc-export-header__tabs" aria-label="<?php esc_attr_e( 'Sections', 'export-woocommerce' ); ?>">
					<?php foreach ( $tabs as $url => $title ) : ?>
						<a href="<?php echo esc_url( $url ); ?>"<?php echo ( $url === $current ? ' class="current" aria-current="page"' : '' ); ?>><?php echo esc_html( $title ); ?></a>
					<?php endforeach; ?>
				</nav>
			</div>
			<?php
		}

		/**
		 * Add WooCommerce > Export. It opens the page in WPFactory > Export.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function add_export_tools_page() {
			add_submenu_page(
				'woocommerce',
				__( 'Export', 'export-woocommerce' ),
				__( 'Export', 'export-woocommerce' ),
				'manage_woocommerce', // phpcs:ignore WordPress.WP.Capabilities.Unknown
				'alg-wc-export-tools',
				'__return_empty_string'
			);
		}

		/**
		 * WooCommerce > Export and the links of older versions open the same page in WPFactory > Export.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function redirect_old_page() {
			if ( 'alg-wc-export-tools' !== $this->get_query_value( 'page' ) || wp_doing_ajax() ) {
				return;
			}
			$args = array();
			foreach ( array_keys( $_GET ) as $key ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				if ( ! in_array( $key, array( 'page', 'tab', 'section', 'alg_wc_export_tool' ), true ) ) {
					$args[ sanitize_key( $key ) ] = rawurlencode( $this->get_query_value( $key ) );
				}
			}
			wp_safe_redirect( add_query_arg( $args, $this->get_tool_url( $this->get_known_tool( $this->get_query_value( 'alg_wc_export_tool' ) ) ) ) );
			exit;
		}

		/**
		 * Get more pages of the tools page.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return array Page ID => `title` and `output` (function).
		 */
		public function get_pages() {
			/**
			 * Filters the added pages of the tools page.
			 *
			 * @since 3.0.0
			 *
			 * @param array $pages Page ID => `title` and `output` (function).
			 */
			return apply_filters( 'alg_wc_export_tools_pages', array() );
		}

		/**
		 * Get the settings section of a tool.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $tool_id Tool ID.
		 *
		 * @return string
		 */
		public function get_tool_section( $tool_id ) {
			$tools = alg_wc_export_get_export_tools_data();
			return ( isset( $tools[ $tool_id ] ) ? ( $tools[ $tool_id ]['section'] ?? $tool_id ) : '' );
		}

		/**
		 * Get the open tool.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return string Tool ID, empty for the dashboard.
		 */
		public function get_current_tool() {
			return $this->get_known_tool( $this->get_query_value( 'section' ) );
		}

		/**
		 * Get the tool or the added page if it exists.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $tool_id Tool ID.
		 *
		 * @return string Tool ID, or empty.
		 */
		public function get_known_tool( $tool_id ) {
			$tools = array_merge( alg_wc_export_get_export_tools_data(), $this->get_pages() );
			return ( isset( $tools[ $tool_id ] ) ? $tool_id : '' );
		}

		/**
		 * Get all tabs: the exports first, then the settings.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array $sections Settings sections: ID => title.
		 *
		 * @return array URL => title.
		 */
		public function get_tabs( $sections ) {
			$tabs = array( $this->get_tool_url() => __( 'Dashboard', 'export-woocommerce' ) );
			foreach ( alg_wc_export_get_export_tools_data() as $tool_id => $tool ) {
				$tabs[ $this->get_tool_url( $tool_id ) ] = ( $tool['tab'] ?? $tool['title'] );
			}
			foreach ( $this->get_pages() as $page_id => $page ) {
				$tabs[ $this->get_tool_url( $page_id ) ] = $page['title'];
			}
			foreach ( $sections as $id => $title ) {
				if ( '' !== $id && ! $this->tool_page->has_settings( (string) $id ) ) { // These are on the page of the export.
					$tabs[ $this->get_section_url( $id ) ] = $title;
				}
			}
			$tabs[ $this->get_section_url() ] = __( 'Settings', 'export-woocommerce' );
			return $tabs;
		}

		/**
		 * The tools page.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function output_tools_page() {
			$tool_id = $this->get_current_tool();
			$pro_box = apply_filters( 'alg_wc_export_settings', $this->get_pro_box_html() );
			echo '<div class="alg-wc-export is-tools' . ( '' !== $pro_box ? ' has-pro-box' : '' ) . '">';
			echo wp_kses_post( $pro_box );
			echo '<div class="alg-wc-export-main">';
			if ( ! alg_wc_export_current_user_can_export() ) {
				echo '<div class="notice notice-info inline"><p>' . esc_html( alg_wc_export_get_no_access_text() ) . '</p></div>';
			}
			$pages = $this->get_pages();
			if ( isset( $pages[ $tool_id ] ) ) {
				if ( alg_wc_export_current_user_can_export() ) {
					call_user_func( $pages[ $tool_id ]['output'] );
				}
			} elseif ( '' === $tool_id ) {
				$this->output_dashboard();
			} else {
				$this->tool_page->output( $tool_id );
			}
			echo '</div></div>';
		}

		/**
		 * The dashboard.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function output_dashboard() {
			/**
			 * Fires at the top of the dashboard.
			 *
			 * @since 3.0.0
			 */
			do_action( 'alg_wc_export_dashboard_top' );

			echo '<div class="alg-wc-export-card alg-wc-export-list">';
			foreach ( alg_wc_export_get_export_tools_data() as $tool_id => $tool ) {
				?>
				<div class="alg-wc-export-list__row">
					<div>
						<h2><a href="<?php echo esc_url( $this->get_tool_url( $tool_id ) ); ?>"><?php echo esc_html( $tool['title'] ); ?></a></h2>
						<p><?php echo esc_html( $tool['desc'] ); ?></p>
					</div>
					<div class="alg-wc-export-buttons">
						<a class="button button-primary" href="<?php echo esc_url( $this->get_tool_url( $tool_id ) ); ?>"><?php esc_html_e( 'Open', 'export-woocommerce' ); ?></a>
						<?php if ( $this->tool_page->has_settings( $tool_id ) ) : ?>
							<a class="button" href="<?php echo esc_url( add_query_arg( 'guide', 1, $this->get_tool_url( $tool_id ) ) ); ?>"><?php esc_html_e( 'Wizard', 'export-woocommerce' ); ?></a>
						<?php endif; ?>
					</div>
				</div>
				<?php
			}
			echo wp_kses_post( apply_filters( 'alg_wc_export_settings', $this->get_pro_rows_html() ) );
			echo '</div>';

			/**
			 * Fires at the end of the dashboard.
			 *
			 * @since 3.0.0
			 */
			do_action( 'alg_wc_export_dashboard_bottom' );
		}

		/**
		 * Download buttons.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $tool_id Tool ID.
		 * @param array  $args    Arguments of the address.
		 * @param array  $only    Only these formats, empty for all.
		 */
		public function output_download_buttons( $tool_id, $args = array(), $only = array() ) {
			if ( ! alg_wc_export_current_user_can_export() ) {
				return;
			}
			$formats = Alg_WC_Export_Job::get_formats();
			$first   = alg_wc_export_get_option( 'alg_export_' . $tool_id . '_fields_file_type', 'csv' );
			$first   = ( isset( $formats[ $first ] ) ? $first : 'csv' );
			foreach ( $formats as $format => $data ) {
				if ( ! empty( $only ) && ! in_array( $format, $only, true ) ) {
					continue;
				}
				echo '<a class="button' . ( $format === $first ? ' button-primary' : '' ) . ' alg-wc-export-download" data-tool="' . esc_attr( $tool_id ) . '" data-format="' . esc_attr( $format ) . '" href="' . esc_url( alg_wc_export()->core->get_download_url( $tool_id, $format, $args ) ) . '">' .
					esc_html( $data['title'] ) .
				'</a> ';
			}

			/**
			 * Fires after the download buttons.
			 *
			 * @since 3.0.0
			 *
			 * @param string $tool_id Tool ID.
			 */
			do_action( 'alg_wc_export_after_download_buttons', $tool_id );
		}

		/**
		 * The list of fields: choose, order and rename.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $id       ID of the field.
		 * @param string $title    Title.
		 * @param array  $options  All fields: ID => title.
		 * @param array  $selected Chosen fields in their order: ID => column title.
		 * @param array  $titles   Own column titles.
		 */
		public function output_picker( $id, $title, $options, $selected, $titles ) {
			$selected = array_keys( $selected );
			$order    = array_merge( $selected, array_diff( array_keys( $options ), $selected ) );
			?>
			<div class="alg-wc-export-picker" role="group" aria-label="<?php echo esc_attr( $title ); ?>">
				<p class="alg-wc-export-picker__top">
					<span>
						<?php
						/* translators: %s: Number of fields. */
						echo wp_kses_post( sprintf( __( 'Chosen fields: %s. Drag to change the order, type to rename a column.', 'export-woocommerce' ), '<b class="alg-wc-export-picker__count">' . count( $selected ) . '</b>' ) );
						?>
					</span>
					<button type="button" class="button button-small" data-check="all"><?php esc_html_e( 'All', 'export-woocommerce' ); ?></button>
					<button type="button" class="button button-small" data-check="none"><?php esc_html_e( 'None', 'export-woocommerce' ); ?></button>
				</p>
				<input type="hidden" name="<?php echo esc_attr( $id ); ?>[]" value="">
				<?php if ( 'alg_export_products_fields' === $id ) : ?>
					<input type="hidden" name="<?php echo esc_attr( $id ); ?>_sorted" value="">
				<?php endif; ?>
				<ul>
					<?php foreach ( $order as $field_id ) : ?>
						<li>
							<span class="dashicons dashicons-menu alg-wc-export-picker__handle" aria-hidden="true"></span>
							<label><input type="checkbox" name="<?php echo esc_attr( $id ); ?>[]" value="<?php echo esc_attr( $field_id ); ?>"<?php checked( in_array( $field_id, $selected, true ) ); ?>> <?php echo esc_html( $options[ $field_id ] ); ?></label>
							<?php /* translators: %s: Field name. */ ?>
							<input type="text" name="<?php echo esc_attr( $id ); ?>_titles[<?php echo esc_attr( $field_id ); ?>]" value="<?php echo esc_attr( $titles[ $field_id ] ?? '' ); ?>" placeholder="<?php echo esc_attr( $options[ $field_id ] ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Column title for %s', 'export-woocommerce' ), $options[ $field_id ] ) ); ?>">
							<span class="alg-wc-export-picker__move">
								<?php /* translators: %s: Field name. */ ?>
								<button type="button" data-move="up" aria-label="<?php echo esc_attr( sprintf( __( 'Move %s up', 'export-woocommerce' ), $options[ $field_id ] ) ); ?>"><span class="dashicons dashicons-arrow-up-alt2" aria-hidden="true"></span></button>
								<?php /* translators: %s: Field name. */ ?>
								<button type="button" data-move="down" aria-label="<?php echo esc_attr( sprintf( __( 'Move %s down', 'export-woocommerce' ), $options[ $field_id ] ) ); ?>"><span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span></button>
							</span>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
			<?php
		}

		/**
		 * Get the address of the Pro version.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return string
		 */
		public function get_pro_url() {
			return 'https://wpfactory.com/item/export-woocommerce/';
		}

		/**
		 * Get the "Do more with Pro" box.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return string
		 */
		public function get_pro_box_html() {
			$features = array(
				__( 'Automatic exports, every hour, day, week or month', 'export-woocommerce' ),
				__( 'Send files by email, SFTP, FTP or webhook', 'export-woocommerce' ),
				__( 'Invoice files for Xero and QuickBooks, and a tax summary', 'export-woocommerce' ),
				__( 'One file for each supplier, category, brand or country', 'export-woocommerce' ),
				__( 'A live link for Google Sheets and Excel', 'export-woocommerce' ),
				__( 'Excel files (XLSX)', 'export-woocommerce' ),
			);
			return '<div class="alg-wc-export-card alg-wc-export-pro-box">' .
				'<h2>' . esc_html__( 'Do more with Pro', 'export-woocommerce' ) . '</h2>' .
				'<ul><li>' . implode( '</li><li>', array_map( 'esc_html', $features ) ) . '</li></ul>' .
				'<a class="button button-primary" target="_blank" href="' . esc_url( $this->get_pro_url() ) . '">' . esc_html__( 'Get the Pro version', 'export-woocommerce' ) . '</a>' .
			'</div>';
		}

		/**
		 * Get the rows about Pro for the dashboard.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return string
		 */
		public function get_pro_rows_html() {
			$rows = array(
				__( 'Saved and Automatic Exports', 'export-woocommerce' ) => __( 'Every hour, day, week or month, or when an order gets a status. Sent by email, SFTP, FTP or webhook, with one file for each supplier if you like.', 'export-woocommerce' ),
				__( 'Xero, QuickBooks and Tax Summary', 'export-woocommerce' ) => __( 'Invoice files for your accounting program, and the tax of each month by rate and country.', 'export-woocommerce' ),
				__( 'Live Link for Google Sheets and Excel', 'export-woocommerce' ) => __( 'A sheet that reads fresh data from your store by itself.', 'export-woocommerce' ),
			);
			$html = '';
			foreach ( $rows as $title => $desc ) {
				$html .= '<div class="alg-wc-export-list__row"><div>' .
					'<h2>' . esc_html( $title ) . ' <a class="alg-wc-export-pro-badge" target="_blank" href="' . esc_url( $this->get_pro_url() ) . '">' . esc_html__( 'Pro', 'export-woocommerce' ) . '</a></h2>' .
					'<p>' . esc_html( $desc ) . '</p>' .
				'</div></div>';
			}
			return $html;
		}

		/**
		 * Text about the rows on the screen.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $tool_id Tool ID.
		 * @param array  $data    Preview data.
		 * @param array  $dates   Dates.
		 *
		 * @return string
		 */
		public function get_rows_text( $tool_id, $data, $dates ) {
			$count = count( $data['rows'] );
			if ( 0 === $count ) {
				return __( 'Nothing to export with these filters.', 'export-woocommerce' );
			}
			$rows = number_format_i18n( $count );
			if ( $data['is_all'] ) {
				/* translators: %s: Number of rows. */
				$text = sprintf( _n( '%s row.', '%s rows.', $count, 'export-woocommerce' ), $rows );
			} elseif ( in_array( $tool_id, array( 'orders', 'customers' ), true ) && '' === alg_wc_export()->core->get_text_filter() ) {
				/* translators: %1$s: Number of rows on the screen, %2$s: Number of all rows. */
				$text = sprintf( __( 'Showing %1$s of %2$s rows. The file has all of them.', 'export-woocommerce' ), $rows, number_format_i18n( $data['total'] ) );
			} else {
				/* translators: %s: Number of rows on the screen. */
				$text = sprintf( __( 'Showing the first %s rows. The file has all of them.', 'export-woocommerce' ), $rows );
			}
			if ( '' !== $dates[0] . $dates[1] ) {
				$text .= ' ' . ( '' !== $dates[0] ? $dates[0] : '...' ) . ' - ' . ( '' !== $dates[1] ? $dates[1] : '...' );
			}
			return $text;
		}

		/**
		 * Text about the order statuses that are chosen in the settings.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $tool_id Tool ID.
		 */
		public function output_status_text( $tool_id ) {
			$statuses = array_intersect_key( wc_get_order_statuses(), array_flip( alg_wc_export_get_statuses( $tool_id ) ) );
			if ( ! empty( $statuses ) ) {
				/* translators: %s: Order statuses. */
				echo esc_html( sprintf( __( 'Only orders with status: %s.', 'export-woocommerce' ), implode( ', ', $statuses ) ) );
			}
		}
	}

endif;

return new Alg_WC_Export_Admin_Pages();

<?php
/**
 * Export WooCommerce - Settings
 *
 * @version 3.0.0
 * @since   1.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Export\Settings
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Settings_Export' ) ) :

	/**
	 * Alg_WC_Settings_Export class.
	 *
	 * @version 2.4.0
	 * @since   1.0.0
	 */
	class Alg_WC_Settings_Export extends WC_Settings_Page {

		/**
		 * Constructor.
		 *
		 * @version 2.3.1
		 * @since   1.0.0
		 */
		public function __construct() {
			$this->id    = 'alg_wc_export';
			$this->label = __( 'Export', 'export-woocommerce' );

			parent::__construct();

			// Header.
			add_action( 'all_admin_notices', array( $this, 'output_header' ), 0 );

			// Fields.
			add_action( 'woocommerce_admin_field_alg_wc_export_fields', array( $this, 'output_fields_picker' ) );
			add_action( 'woocommerce_admin_field_alg_wc_export_card_start', array( $this, 'output_card_start' ) );
			add_action( 'woocommerce_admin_field_alg_wc_export_card_end', array( $this, 'output_card_end' ) );

			add_filter( 'woocommerce_admin_settings_sanitize_option', array( $this, 'maybe_unsanitize_option' ), PHP_INT_MAX, 3 );

			require_once plugin_dir_path( ALG_WC_EXPORT_FILE ) . 'includes/import/class-alg-wc-export-import-products.php';

			// Sections.
			require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-export-settings-section.php';
			require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-export-settings-general.php';
			require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-export-settings-products.php';
			require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-export-settings-orders.php';
			require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-export-settings-orders-items.php';
			require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-export-settings-customers.php';
			require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-export-settings-customers-from-orders.php';

			/**
			 * Fires before the "Import" section is added, for more sections.
			 *
			 * @since 3.0.0
			 */
			do_action( 'alg_wc_export_settings_sections' );

			require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-export-settings-import.php';
		}

		/**
		 * Maybe unsanitize option.
		 *
		 * @version 1.3.0
		 * @since   1.3.0
		 *
		 * @param mixed $value     The sanitized value.
		 * @param array $option    The option array.
		 * @param mixed $raw_value The raw value.
		 *
		 * @return mixed The maybe unsanitized value.
		 */
		public function maybe_unsanitize_option( $value, $option, $raw_value ) {
			if ( isset( $option['type'] ) && in_array( $option['type'], array( 'alg_wc_export_fields', 'alg_wc_export_titles' ), true ) && is_array( $value ) ) {
				$value = array_filter( $value, 'strlen' );
				return ( 'alg_wc_export_fields' === $option['type'] ? array_values( $value ) : $value );
			}
			return ( ! empty( $option['alg_wc_export_raw'] ) ? $raw_value : $value );
		}

		/**
		 * The header bar, instead of the title of the WPFactory library.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function output_header() {
			if ( ! alg_wc_export()->admin_pages->is_settings_page() ) {
				return;
			}
			global $current_section;

			$this->remove_library_title();

			$pages = alg_wc_export()->admin_pages;
			$pages->output_header(
				$pages->get_tabs( $this->get_sections() ),
				( $pages->is_tools_page() ? $pages->get_tool_url( $pages->get_current_tool() ) : $pages->get_section_url( $current_section ) )
			);
		}

		/**
		 * Remove the title of the WPFactory library on this tab.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function remove_library_title() {
			global $wp_filter;
			if ( empty( $wp_filter['all_admin_notices'] ) ) {
				return;
			}
			foreach ( $wp_filter['all_admin_notices']->callbacks as $priority => $callbacks ) {
				foreach ( $callbacks as $callback ) {
					$function = $callback['function'];
					if (
						is_array( $function ) &&
						is_a( $function[0], 'WPFactory\\WPFactory_Admin_Menu\\WC_Settings_Menu_Item_Swapper' ) &&
						'add_page_title' === $function[1]
					) {
						remove_action( 'all_admin_notices', $function, $priority );
					}
				}
			}
		}

		/**
		 * Output sections: they are in the header bar.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function output_sections() {}

		/**
		 * Output an export page, or the settings in cards.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function output() {
			global $current_section;
			if ( 'import' === $current_section ) {
				return; // See `Alg_WC_Export_Import_Products`.
			}

			if ( alg_wc_export()->admin_pages->is_tools_page() ) {
				$GLOBALS['hide_save_button'] = 1;
				echo '</form>'; // These pages have their own forms, so the form of WooCommerce ends here.
				alg_wc_export()->admin_pages->output_tools_page();
				return;
			}

			$section         = $current_section;
			$current_section = $this->get_section_id( $section ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

			$fields = array();
			foreach ( $this->get_settings() as $field ) {
				if ( 'title' === $field['type'] ) {
					$fields[] = array( 'type' => 'alg_wc_export_card_start' );
				}
				$fields[] = $field;
				if ( 'sectionend' === $field['type'] ) {
					$fields[] = array( 'type' => 'alg_wc_export_card_end' );
				}
			}

			$pro_box = apply_filters( 'alg_wc_export_settings', alg_wc_export()->admin_pages->get_pro_box_html() );

			echo '<div class="alg-wc-export' . ( '' !== $pro_box ? ' has-pro-box' : '' ) . '">';
			echo wp_kses_post( $pro_box );
			echo '<div class="alg-wc-export-main">';

			/**
			 * Fires before the settings of a section.
			 *
			 * @since 3.0.0
			 *
			 * @param string $current_section Section ID.
			 */
			do_action( 'alg_wc_export_before_settings', $current_section );

			WC_Admin_Settings::output_fields( $fields );

			echo '</div></div>';

			$current_section = $section; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		}

		/**
		 * Get the ID of a section. The general settings have no ID, "general" is only in the address.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $section Section in the address.
		 *
		 * @return string
		 */
		private function get_section_id( $section ) {
			return ( 'general' === $section ? '' : $section );
		}

		/**
		 * Output card start.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function output_card_start() {
			echo '<div class="alg-wc-export-card">';
		}

		/**
		 * Output card end.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function output_card_end() {
			echo '</div>';
		}

		/**
		 * The list of fields: choose, order and rename.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array $field Field.
		 */
		public function output_fields_picker( $field ) {
			?>
			<tr>
				<th scope="row" class="titledesc"><?php echo esc_html( $field['title'] ); ?></th>
				<td class="forminp">
					<?php
					alg_wc_export()->admin_pages->output_picker(
						$field['id'],
						$field['title'],
						$field['options'],
						alg_wc_export_get_columns( $field['tool'], $field['options'], $field['default'] ),
						(array) get_option( $field['id'] . '_titles', array() )
					);
					?>
				</td>
			</tr>
			<?php
		}

		/**
		 * Get settings.
		 *
		 * @version 2.2.5
		 * @since   1.0.0
		 */
		public function get_settings() {
			global $current_section;
			if ( 'import' === $current_section ) {
				return array();
			}
			return array_merge(
				apply_filters( 'woocommerce_get_settings_' . $this->id . '_' . $current_section, array() ),
				array(
					array(
						'title' => __( 'Reset Settings', 'export-woocommerce' ),
						'type'  => 'title',
						'id'    => $this->id . '_' . $current_section . '_reset_options',
					),
					array(
						'title'   => __( 'Reset section settings', 'export-woocommerce' ),
						'desc'    => '<strong>' . __( 'Reset', 'export-woocommerce' ) . '</strong>',
						'id'      => $this->id . '_' . $current_section . '_reset',
						'default' => 'no',
						'type'    => 'checkbox',
					),
					array(
						'type' => 'sectionend',
						'id'   => $this->id . '_' . $current_section . '_reset_options',
					),
				)
			);
		}

		/**
		 * Maybe reset settings.
		 *
		 * @version 1.4.0
		 * @since   1.3.0
		 */
		public function maybe_reset_settings() {
			global $current_section;
			if ( 'yes' === get_option( $this->id . '_' . $current_section . '_reset', 'no' ) ) {
				foreach ( $this->get_settings() as $value ) {
					if ( isset( $value['id'] ) ) {
						$id = explode( '[', $value['id'] );
						delete_option( $id[0] );
					}
				}
				add_action( 'admin_notices', array( $this, 'admin_notice_settings_reset' ) );
			}
		}

		/**
		 * Admin notice settings reset.
		 *
		 * @version 2.4.0
		 * @since   1.4.0
		 */
		public function admin_notice_settings_reset() {
			echo '<div class="notice notice-warning is-dismissible"><p><strong>' .
				esc_html__( 'Your settings have been reset.', 'export-woocommerce' ) .
			'</strong></p></div>';
		}

		/**
		 * Save.
		 *
		 * @version 3.0.0
		 * @since   1.3.0
		 */
		public function save() {
			global $current_section;
			$section         = $current_section;
			$current_section = $this->get_section_id( $section ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			parent::save();
			$this->maybe_reset_settings();
			$current_section = $section; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		}
	}

endif;

return new Alg_WC_Settings_Export();

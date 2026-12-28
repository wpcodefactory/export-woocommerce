<?php
/**
 * Export WooCommerce - General Section Settings
 *
 * @version 3.0.0
 * @since   1.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Export\Settings
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Export_Settings_General' ) ) :

	/**
	 * Alg_WC_Export_Settings_General class.
	 *
	 * @version 3.0.0
	 * @since   1.0.0
	 */
	class Alg_WC_Export_Settings_General extends Alg_WC_Export_Settings_Section {

		/**
		 * Constructor.
		 *
		 * @version 3.0.0
		 * @since   1.0.0
		 */
		public function __construct() {
			$this->id   = '';
			$this->desc = __( 'General', 'export-woocommerce' );
			parent::__construct();
		}

		/**
		 * Get settings.
		 *
		 * @version 3.0.0
		 * @since   1.0.0
		 *
		 * @todo (dev) Add link to tools Dashboard.
		 * @todo (dev) Add more info (e.g., Wrap).
		 * @todo (dev) Maybe add more secondary separators (i.e. for each column)?
		 */
		public function get_settings() {
			$settings = array(
				array(
					'title' => __( 'Export Options', 'export-woocommerce' ),
					'type'  => 'title',
					'id'    => 'alg_wc_export_options',
				),
				array(
					'title'             => __( 'CSV Separator', 'export-woocommerce' ),
					'id'                => 'alg_export_csv_separator',
					'default'           => ',',
					'type'              => 'text',
					'alg_wc_export_raw' => true,
				),
				array(
					'title'             => __( 'CSV Wrap', 'export-woocommerce' ),
					'id'                => 'alg_export_csv_wrap',
					'default'           => '',
					'type'              => 'text',
					'alg_wc_export_raw' => true,
				),
				array(
					'title'    => __( 'Keep Commas', 'export-woocommerce' ),
					'desc'     => __( 'Keep commas and separators in texts', 'export-woocommerce' ),
					'desc_tip' => __( 'Puts such texts in quotes, so every program reads them correctly. When off, commas become spaces, as in versions before 3.0.0.', 'export-woocommerce' ),
					'id'       => 'alg_export_csv_standard',
					'default'  => alg_wc_export_get_flag_default(),
					'type'     => 'checkbox',
				),
				array(
					'title'    => __( 'Formula Protection', 'export-woocommerce' ),
					'desc'     => __( 'Do not let texts run as formulas in a spreadsheet', 'export-woocommerce' ),
					'desc_tip' => __( 'A customer can type a formula as a name. This puts an apostrophe before texts that start with =, +, - or @, also before phone numbers like +1 555 0100.', 'export-woocommerce' ),
					'id'       => 'alg_export_csv_escape_formulas',
					'default'  => alg_wc_export_get_flag_default(),
					'type'     => 'checkbox',
				),
				array(
					'title'    => __( 'Plain Text', 'export-woocommerce' ),
					'desc'     => __( 'Remove HTML from names and descriptions', 'export-woocommerce' ),
					'id'       => 'alg_export_strip_html',
					'default'  => alg_wc_export_get_flag_default(),
					'type'     => 'checkbox',
				),
				array(
					'title'    => __( 'UTF-8 BOM', 'export-woocommerce' ),
					'desc'     => __( 'Add', 'export-woocommerce' ),
					'desc_tip' => __( 'Add UTF-8 BOM sequence.', 'export-woocommerce' ),
					'id'       => 'alg_export_csv_add_utf_8_bom',
					'default'  => 'yes',
					'type'     => 'checkbox',
				),
				array(
					'title'    => __( 'Content Length Header', 'export-woocommerce' ),
					'desc'     => __( 'Send', 'export-woocommerce' ),
					'desc_tip' => __( 'Disable this if you are experiencing "endless" file download when using "Download CSV" or "Download XML" buttons.', 'export-woocommerce' ),
					'id'       => 'alg_export_csv_send_content_length_header',
					'default'  => 'yes',
					'type'     => 'checkbox',
				),
				array(
					'title'    => __( 'User Capability', 'export-woocommerce' ),
					'desc_tip' => __( 'Who can download the files. Leave blank for administrators only.', 'export-woocommerce' ),
					'desc'     => (
						sprintf(
							/* translators: %s: default capability. */
							__( 'Default: %s (administrators).', 'export-woocommerce' ),
							'<code>manage_options</code>'
						) . ' ' .
						sprintf(
							/* translators: %s: alternative capability. */
							__( 'Try: %s (administrators & shop managers).', 'export-woocommerce' ),
							'<code>manage_woocommerce</code>'
						)
					),
					'id'       => 'alg_export_csv_xml_user_capability',
					'default'  => 'manage_options',
					'type'     => 'text',
				),
				array(
					'title'    => __( 'Timepicker', 'export-woocommerce' ),
					'desc_tip' => __( 'Adds timepicker to all export tools (to "Custom" range).', 'export-woocommerce' ),
					'desc'     => __( 'Add', 'export-woocommerce' ),
					'id'       => 'alg_wc_export_add_timepicker',
					'default'  => 'no',
					'type'     => 'checkbox',
				),
				array(
					'type' => 'sectionend',
					'id'   => 'alg_wc_export_options',
				),
				array(
					'title' => __( 'Secondary Separators Options', 'export-woocommerce' ),
					'type'  => 'title',
					'id'    => 'alg_wc_export_secondary_separators_options',
				),
				array(
					'title'             => __( 'Orders', 'export-woocommerce' ) . ': ' . __( 'Secondary Separator', 'export-woocommerce' ),
					'desc'              => (
						sprintf(
							/* translators: %s: column list. */
							__( 'Used in: %s columns.', 'export-woocommerce' ),
							'"' . implode(
								'", "',
								array(
									__( 'Order Product Input Fields', 'export-woocommerce' ),
									__( 'Backend Order Notes', 'export-woocommerce' ),
									__( 'Order Items', 'export-woocommerce' ),
								)
							) . '"'
						) . ' ' .
						sprintf(
							/* translators: %s: default separator. */
							__( 'Default: %s', 'export-woocommerce' ),
							'<code>&nbsp;/&nbsp;</code>'
						)
					),
					'id'                => 'alg_export_csv_separator_2_orders',
					'default'           => ' / ',
					'type'              => 'text',
					'alg_wc_export_raw' => true,
				),
				array(
					'title'             => __( 'Orders', 'export-woocommerce' ) . ': ' . __( 'Third Separator', 'export-woocommerce' ),
					'desc'              => (
						sprintf(
							/* translators: %s: column list. */
							__( 'Used in: %s columns.', 'export-woocommerce' ),
							'"' . implode(
								'", "',
								array(
									__( 'Item Product Input Fields', 'export-woocommerce' ),
									__( 'Order Product Input Fields', 'export-woocommerce' ),
									__( 'Item Meta', 'export-woocommerce' ),
									__( 'Item Variation Meta', 'export-woocommerce' ),
									__( 'Order Items', 'export-woocommerce' ),
								)
							) . '"'
						) . ' ' .
						sprintf(
							/* translators: %s: default separator. */
							__( 'Default: %s', 'export-woocommerce' ),
							'<code>,&nbsp;</code>'
						)
					),
					'id'                => 'alg_export_csv_separator_3_orders',
					'default'           => ', ',
					'type'              => 'text',
					'alg_wc_export_raw' => true,
				),
				array(
					'title'             => __( 'Customers', 'export-woocommerce' ) . ': ' . __( 'Secondary Separator', 'export-woocommerce' ),
					'desc'              => (
						sprintf(
							/* translators: %s: column list. */
							__( 'Used in: %s column.', 'export-woocommerce' ),
							'"' . implode(
								'", "',
								array(
									__( 'User Roles', 'export-woocommerce' ),
								)
							) . '"'
						) . ' ' .
						sprintf(
							/* translators: %s: default separator. */
							__( 'Default: %s', 'export-woocommerce' ),
							'<code>&nbsp;/&nbsp;</code>'
						)
					),
					'id'                => 'alg_export_csv_separator_2_customers',
					'default'           => ' / ',
					'type'              => 'text',
					'alg_wc_export_raw' => true,
				),
				array(
					'title'             => __( 'Products', 'export-woocommerce' ) . ': ' . __( 'Secondary Separator', 'export-woocommerce' ),
					'desc'              => (
						sprintf(
							/* translators: %s: column list. */
							__( 'Used in: %s columns.', 'export-woocommerce' ),
							'"' . implode(
								'", "',
								array(
									__( 'Stock Quantity', 'export-woocommerce' ),
									__( 'Total Stock', 'export-woocommerce' ),
									__( 'Regular Price', 'export-woocommerce' ),
									__( 'Sale Price', 'export-woocommerce' ),
									__( 'Price', 'export-woocommerce' ),
									__( 'Variation Attributes', 'export-woocommerce' ),
								)
							) . '"'
						) . ' ' .
						sprintf(
							/* translators: %s: default separator. */
							__( 'Default: %s', 'export-woocommerce' ),
							'<code>/</code>'
						)
					),
					'id'                => 'alg_export_csv_separator_2_products',
					'default'           => '/',
					'type'              => 'text',
					'alg_wc_export_raw' => true,
				),
				array(
					'type' => 'sectionend',
					'id'   => 'alg_wc_export_secondary_separators_options',
				),
				array(
					'title' => __( 'Advanced Options', 'export-woocommerce' ),
					'type'  => 'title',
					'id'    => 'alg_wc_export_advanced_options',
				),
				array(
					'title'             => __( 'Block Size', 'export-woocommerce' ),
					'desc_tip'          => __( 'Number of items to process in one iteration.', 'export-woocommerce' ),
					'type'              => 'number',
					'id'                => 'alg_wc_export_wp_query_block_size',
					'default'           => 1024,
					'custom_attributes' => array( 'min' => 1 ),
				),
				array(
					'title'             => __( 'Time Limit', 'export-woocommerce' ),
					'desc_tip'          => __( 'Export tools maximum time limit in seconds.', 'export-woocommerce' ) . ' ' .
						__( 'If set to minus one, option is ignored and default time limit is used.', 'export-woocommerce' ) . ' ' .
						__( 'If set to zero, no time limit is imposed.', 'export-woocommerce' ),
					'type'              => 'number',
					'id'                => 'alg_wc_export_time_limit',
					'default'           => -1,
					'custom_attributes' => array( 'min' => -1 ),
				),
				array(
					'title'    => __( 'AJAX Download', 'export-woocommerce' ),
					'desc_tip' => __( 'Makes the file in steps and shows the progress. Large exports do not stop halfway.', 'export-woocommerce' ),
					'desc'     => __( 'Enable', 'export-woocommerce' ),
					'type'     => 'checkbox',
					'id'       => 'alg_wc_export_ajax_download',
					'default'  => alg_wc_export_get_flag_default(),
				),
				array(
					'type' => 'sectionend',
					'id'   => 'alg_wc_export_advanced_options',
				),
			);
			return $settings;
		}
	}

endif;

return new Alg_WC_Export_Settings_General();

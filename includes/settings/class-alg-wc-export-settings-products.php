<?php
/**
 * Export WooCommerce - Products Section Settings
 *
 * @version 3.0.0
 * @since   1.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Export\Settings
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Export_Settings_Products' ) ) :

	/**
	 * Alg_WC_Export_Settings_Products class.
	 *
	 * @version 3.0.0
	 * @since   1.0.0
	 */
	class Alg_WC_Export_Settings_Products extends Alg_WC_Export_Settings_Section {

		/**
		 * Constructor.
		 *
		 * @version 3.0.0
		 * @since   1.0.0
		 */
		public function __construct() {
			$this->id   = 'products';
			$this->desc = __( 'Products', 'export-woocommerce' );
			parent::__construct();
		}

		/**
		 * Get settings.
		 *
		 * @version 3.0.0
		 * @since   1.0.0
		 *
		 * @todo (v2.4.0) `alg_export_products_fields_end_date`: Datepicker not working properly?
		 */
		public function get_settings() {
			$settings = array(
				array(
					'title' => __( 'Export Products Options', 'export-woocommerce' ),
					'type'  => 'title',
					'desc'  => alg_wc_export_get_tool_description( $this->id ),
					'id'    => 'alg_wc_export_products_options',
				),
				array(
					'title'   => __( 'Export Products Fields', 'export-woocommerce' ),
					'id'      => 'alg_export_products_fields',
					'default' => alg_wc_export()->fields_helper->get_product_export_default_fields_ids(),
					'type'    => 'alg_wc_export_fields',
					'options' => alg_wc_export()->fields_helper->get_product_export_fields(),
					'tool'    => 'products',
				),
				array(
					'id'      => 'alg_export_products_fields_titles',
					'default' => array(),
					'type'    => 'alg_wc_export_titles',
				),
				array(
					'id'      => 'alg_export_products_fields_sorted', // Until version 3.0.0 the order of the fields was saved here.
					'default' => '',
					'type'    => 'alg_wc_export_sorted',
				),
				array(
					'title'    => __( 'Export Product Attribute', 'export-woocommerce' ),
					'desc_tip' => __( 'Each attribute gets its own column.', 'export-woocommerce' ),
					'id'       => 'alg_export_products_attribute',
					'default'  => array(),
					'type'     => 'multiselect',
					'class'    => 'wc-enhanced-select',
					'options'  => alg_wc_export()->fields_helper->get_product_export_attribute(),
				),
				array(
					'title'    => __( 'Variation Product on a New Row', 'export-woocommerce' ),
					'desc_tip' => __( 'Export variation product data on a separate row.', 'export-woocommerce' ),
					'desc'     => __( 'Enabled', 'export-woocommerce' ),
					'id'       => 'alg_export_products_variation_newline',
					'type'     => 'checkbox',
					'default'  => 'no',
				),
				array(
					'title'             => __( 'Additional Export Products Meta Fields', 'export-woocommerce' ),
					'desc_tip'          => __( 'Save changes after you change this number.', 'export-woocommerce' ),
					'id'                => 'alg_export_products_fields_additional_total_number',
					'default'           => 1,
					'type'              => 'number',
					'desc'              => $this->get_save_button(),
					'custom_attributes' => array(
						'step' => '1',
						'min'  => '1',
					),
				),
			);

			$total_number_additional_fields = get_option( 'alg_export_products_fields_additional_total_number', 1 );
			for ( $i = 1; $i <= $total_number_additional_fields; $i++ ) {
				$settings = array_merge(
					$settings,
					array(
						array(
							'title'   => __( 'Meta Field', 'export-woocommerce' ) . ' #' . $i,
							'id'      => 'alg_export_products_fields_additional_enabled_' . $i,
							'desc'    => __( 'Enabled', 'export-woocommerce' ),
							'type'    => 'checkbox',
							'default' => 'no',
						),
						array(
							'desc'    => __( 'Title', 'export-woocommerce' ),
							'id'      => 'alg_export_products_fields_additional_title_' . $i,
							'type'    => 'text',
							'default' => '',
						),
						array(
							'desc'     => __( 'Value', 'export-woocommerce' ),
							'desc_tip' => __( 'Enter product meta key to retrieve (can be custom field name).', 'export-woocommerce' ),
							'id'       => 'alg_export_products_fields_additional_value_' . $i,
							'type'     => 'text',
							'default'  => '',
						),
					)
				);
			}

			$settings = array_merge(
				$settings,
				array(
					array(
						'type' => 'sectionend',
						'id'   => 'alg_wc_export_products_options',
					),
					array(
						'title' => __( 'Filter Options', 'export-woocommerce' ),
						'type'  => 'title',
						'id'    => 'alg_wc_export_products_filter_options',
					),
					array(
						'title'    => __( 'Date Filter', 'export-woocommerce' ),
						'id'       => 'alg_export_products_fields_date_filter',
						'default'  => '',
						'type'     => 'select',
						'class'    => 'wc-enhanced-select',
						'options'  => array(
							''                     => __( 'All time', 'export-woocommerce' ),
							'year'                 => __( 'This Year', 'export-woocommerce' ),
							'last_month'           => __( 'Last month', 'export-woocommerce' ),
							'this_month'           => __( 'This month', 'export-woocommerce' ),
							'last_7_days'          => __( 'Last 7 days', 'export-woocommerce' ),
							'last_14_days'         => __( 'Last 14 days', 'export-woocommerce' ),
							'last_30_days'         => __( 'Last 30 days', 'export-woocommerce' ),
							'last_3_months'        => __( 'Last 3 months', 'export-woocommerce' ),
							'last_6_months'        => __( 'Last 6 months', 'export-woocommerce' ),
							'last_12_months'       => __( 'Last 12 months', 'export-woocommerce' ),
							'last_24_months'       => __( 'Last 24 months', 'export-woocommerce' ),
							'last_36_months'       => __( 'Last 36 months', 'export-woocommerce' ),
							'same_days_last_month' => __( 'Same days last month', 'export-woocommerce' ),
							'same_days_last_year'  => __( 'Same days last year', 'export-woocommerce' ),
							'last_year'            => __( 'Last year', 'export-woocommerce' ),
							'yesterday'            => __( 'Yesterday', 'export-woocommerce' ),
							'today'                => __( 'Today', 'export-woocommerce' ),
							'custom_date_range'    => __( 'Custom Date Range', 'export-woocommerce' ),
						),
					),
					array(
						'title'             => __( 'From', 'export-woocommerce' ),
						'id'                => 'alg_export_products_fields_from_date',
						'type'              => 'text',
						'default'           => '',
						'placeholder'       => 'YYYY-MM-DD',
						'class'             => 'alg-wc-export-date',
						'custom_attributes' => array( 'autocomplete' => 'off' ),
					),
					array(
						'title'             => __( 'To', 'export-woocommerce' ),
						'id'                => 'alg_export_products_fields_end_date',
						'type'              => 'text',
						'default'           => '',
						'placeholder'       => 'YYYY-MM-DD',
						'class'             => 'alg-wc-export-date',
						'custom_attributes' => array( 'autocomplete' => 'off' ),
					),
					array(
						'title'    => __( 'Download File Type', 'export-woocommerce' ),
						'desc_tip' => __( 'Select file type.', 'export-woocommerce' ),
						'desc'     => '',
						'id'       => 'alg_export_products_fields_file_type',
						'default'  => 'csv',
						'type'     => 'select',
						'class'    => 'wc-enhanced-select',
						'options'  => array(
							'csv' => __( 'CSV', 'export-woocommerce' ),
							'xml' => __( 'XML', 'export-woocommerce' ),
						),
					),
					array(
						'type' => 'sectionend',
						'id'   => 'alg_wc_export_products_filter_options',
					),
				)
			);
			return $settings;
		}
	}

endif;

return new Alg_WC_Export_Settings_Products();

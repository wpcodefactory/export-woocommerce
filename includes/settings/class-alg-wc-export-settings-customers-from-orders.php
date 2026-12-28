<?php
/**
 * Export WooCommerce - Customers from Orders Section Settings
 *
 * @version 3.0.0
 * @since   1.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Export\Settings
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Export_Settings_Customers_From_Orders' ) ) :

	/**
	 * Alg_WC_Export_Settings_Customers_From_Orders class.
	 *
	 * @version 3.0.0
	 * @since   1.0.0
	 */
	class Alg_WC_Export_Settings_Customers_From_Orders extends Alg_WC_Export_Settings_Section {

		/**
		 * Constructor.
		 *
		 * @version 3.0.0
		 * @since   1.0.0
		 */
		public function __construct() {
			$this->id   = 'customers_from_orders';
			$this->desc = __( 'Customers from Orders', 'export-woocommerce' );
			parent::__construct();
		}

		/**
		 * Get settings.
		 *
		 * @version 3.0.0
		 * @since   1.0.0
		 *
		 * @todo (v2.4.0) `alg_export_customers_from_orders_fields_end_date`: Datepicker not working properly?
		 * @todo (dev) Add "Additional Export Fields".
		 */
		public function get_settings() {
			$settings = array(
				array(
					'title' => __( 'Export Customers from Orders Options', 'export-woocommerce' ),
					'type'  => 'title',
					'id'    => 'alg_export_customers_from_orders_options',
					'desc'  => alg_wc_export_get_tool_description( $this->id ),
				),
				array(
					'title'   => __( 'Export Customers from Orders Fields', 'export-woocommerce' ),
					'id'      => 'alg_export_customers_from_orders_fields',
					'default' => alg_wc_export()->fields_helper->get_customer_from_order_export_default_fields_ids(),
					'type'    => 'alg_wc_export_fields',
					'options' => alg_wc_export()->fields_helper->get_customer_from_order_export_fields(),
					'tool'    => 'customers_from_orders',
				),
				array(
					'id'      => 'alg_export_customers_from_orders_fields_titles',
					'default' => array(),
					'type'    => 'alg_wc_export_titles',
				),
				$this->get_statuses_setting(),
				array(
					'type' => 'sectionend',
					'id'   => 'alg_export_customers_from_orders_options',
				),
			);

			// Additional filter parameters for AJAX.
			$settings = array_merge(
				$settings,
				array(
					array(
						'title' => __( 'Filter Options', 'export-woocommerce' ),
						'type'  => 'title',
						'id'    => 'alg_wc_export_customers_from_orders_filter_options',
					),
					array(
						'title'    => __( 'Date Filter', 'export-woocommerce' ),
						'id'       => 'alg_export_customers_from_orders_fields_date_filter',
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
						'id'                => 'alg_export_customers_from_orders_fields_from_date',
						'type'              => 'text',
						'default'           => '',
						'placeholder'       => 'YYYY-MM-DD',
						'class'             => 'alg-wc-export-date',
						'custom_attributes' => array( 'autocomplete' => 'off' ),
					),
					array(
						'title'             => __( 'To', 'export-woocommerce' ),
						'id'                => 'alg_export_customers_from_orders_fields_end_date',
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
						'id'       => 'alg_export_customers_from_orders_fields_file_type',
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
						'id'   => 'alg_wc_export_customers_from_orders_filter_options',
					),
				)
			);

			return $settings;
		}
	}

endif;

return new Alg_WC_Export_Settings_Customers_From_Orders();

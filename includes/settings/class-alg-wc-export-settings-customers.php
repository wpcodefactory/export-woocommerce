<?php
/**
 * Export WooCommerce - Customers Section Settings
 *
 * @version 3.0.0
 * @since   1.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Export\Settings
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Export_Settings_Customers' ) ) :

	/**
	 * Alg_WC_Export_Settings_Customers class.
	 *
	 * @version 3.0.0
	 * @since   1.0.0
	 */
	class Alg_WC_Export_Settings_Customers extends Alg_WC_Export_Settings_Section {

		/**
		 * Constructor.
		 *
		 * @version 3.0.0
		 * @since   1.0.0
		 */
		public function __construct() {
			$this->id   = 'customers';
			$this->desc = __( 'Customers', 'export-woocommerce' );
			parent::__construct();
		}

		/**
		 * Get settings.
		 *
		 * @version 3.0.0
		 * @since   1.0.0
		 *
		 * @todo (dev) add "Additional Export Fields"?
		 */
		public function get_settings() {
			// Prepare user roles options.
			global $wp_roles;
			$user_roles    = array();
			$wp_user_roles = apply_filters(
				'editable_roles',
				(
					isset( $wp_roles ) && is_object( $wp_roles ) ?
					$wp_roles->roles :
					array()
				)
			);
			foreach ( $wp_user_roles as $role_key => $role ) {
				$user_roles[ $role_key ] = $role['name'];
			}

			// Settings.
			$settings = array(
				array(
					'title' => __( 'Export Customers Options', 'export-woocommerce' ),
					'type'  => 'title',
					'id'    => 'alg_wc_export_customers_options',
					'desc'  => alg_wc_export_get_tool_description( $this->id ),
				),
				array(
					'title'   => __( 'Export Customers Fields', 'export-woocommerce' ),
					'id'      => 'alg_export_customers_fields',
					'default' => alg_wc_export()->fields_helper->get_customer_export_default_fields_ids(),
					'type'    => 'alg_wc_export_fields',
					'options' => alg_wc_export()->fields_helper->get_customer_export_fields(),
					'tool'    => 'customers',
				),
				array(
					'id'      => 'alg_export_customers_fields_titles',
					'default' => array(),
					'type'    => 'alg_wc_export_titles',
				),
				array(
					'title'    => __( 'User Roles', 'export-woocommerce' ),
					'desc_tip' => __( 'Here you can select multiple user roles to export.', 'export-woocommerce' ) . ' ' .
						__( 'If empty - all user roles will be exported.', 'export-woocommerce' ),
					'id'       => 'alg_export_customers_user_roles',
					'default'  => array( 'customer' ),
					'type'     => 'multiselect',
					'class'    => 'chosen_select',
					'options'  => $user_roles,
				),
				array(
					'type' => 'sectionend',
					'id'   => 'alg_wc_export_customers_options',
				),
			);
			return $settings;
		}
	}

endif;

return new Alg_WC_Export_Settings_Customers();

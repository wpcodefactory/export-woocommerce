<?php
/**
 * Export WooCommerce - Functions - Ranges
 *
 * @version 3.0.0
 * @since   1.2.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Export\Functions
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'alg_wc_export_get_day' ) ) {
	/**
	 * Get a day in the time zone of the store.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $format Date format.
	 * @param string $modify Change to today, for example `-7 days`.
	 *
	 * @return string
	 */
	function alg_wc_export_get_day( $format, $modify = 'now' ) {
		return current_datetime()->modify( $modify )->format( $format );
	}
}

if ( ! function_exists( 'alg_wc_export_get_reports_standard_ranges' ) ) {
	/**
	 * Get reports standard ranges.
	 *
	 * @version 3.0.0
	 * @since   1.1.0
	 */
	function alg_wc_export_get_reports_standard_ranges() {
		return array(
			'year'        => array(
				'title'      => __( 'Year', 'export-woocommerce' ),
				'start_date' => alg_wc_export_get_day( 'Y-01-01' ),
				'end_date'   => alg_wc_export_get_day( 'Y-m-d' ),
			),
			'last_month'  => array(
				'title'      => __( 'Last month', 'export-woocommerce' ),
				'start_date' => alg_wc_export_get_day( 'Y-m-d', 'first day of previous month' ),
				'end_date'   => alg_wc_export_get_day( 'Y-m-d', 'last day of previous month' ),
			),
			'this_month'  => array(
				'title'      => __( 'This month', 'export-woocommerce' ),
				'start_date' => alg_wc_export_get_day( 'Y-m-01' ),
				'end_date'   => alg_wc_export_get_day( 'Y-m-d' ),
			),
			'last_7_days' => array(
				'title'      => __( 'Last 7 days', 'export-woocommerce' ),
				'start_date' => alg_wc_export_get_day( 'Y-m-d', '-7 days' ),
				'end_date'   => alg_wc_export_get_day( 'Y-m-d' ),
			),
		);
	}
}

if ( ! function_exists( 'alg_wc_export_get_reports_custom_ranges' ) ) {
	/**
	 * Get reports custom ranges.
	 *
	 * @version 1.1.0
	 * @since   1.1.0
	 */
	function alg_wc_export_get_reports_custom_ranges() {
		return array(
			'last_14_days'         => array(
				'title'      => __( 'Last 14 days', 'export-woocommerce' ),
				'start_date' => alg_wc_export_get_day( 'Y-m-d', '-14 days' ),
				'end_date'   => alg_wc_export_get_day( 'Y-m-d' ),
			),
			'last_30_days'         => array(
				'title'      => __( 'Last 30 days', 'export-woocommerce' ),
				'start_date' => alg_wc_export_get_day( 'Y-m-d', '-30 days' ),
				'end_date'   => alg_wc_export_get_day( 'Y-m-d' ),
			),
			'last_3_months'        => array(
				'title'      => __( 'Last 3 months', 'export-woocommerce' ),
				'start_date' => alg_wc_export_get_day( 'Y-m-d', '-3 months' ),
				'end_date'   => alg_wc_export_get_day( 'Y-m-d' ),
			),
			'last_6_months'        => array(
				'title'      => __( 'Last 6 months', 'export-woocommerce' ),
				'start_date' => alg_wc_export_get_day( 'Y-m-d', '-6 months' ),
				'end_date'   => alg_wc_export_get_day( 'Y-m-d' ),
			),
			'last_12_months'       => array(
				'title'      => __( 'Last 12 months', 'export-woocommerce' ),
				'start_date' => alg_wc_export_get_day( 'Y-m-d', '-12 months' ),
				'end_date'   => alg_wc_export_get_day( 'Y-m-d' ),
			),
			'last_24_months'       => array(
				'title'      => __( 'Last 24 months', 'export-woocommerce' ),
				'start_date' => alg_wc_export_get_day( 'Y-m-d', '-24 months' ),
				'end_date'   => alg_wc_export_get_day( 'Y-m-d' ),
			),
			'last_36_months'       => array(
				'title'      => __( 'Last 36 months', 'export-woocommerce' ),
				'start_date' => alg_wc_export_get_day( 'Y-m-d', '-36 months' ),
				'end_date'   => alg_wc_export_get_day( 'Y-m-d' ),
			),
			'same_days_last_month' => array(
				'title'      => __( 'Same days last month', 'export-woocommerce' ),
				'start_date' => alg_wc_export_get_day( 'Y-m-01', 'first day of previous month' ),
				'end_date'   => min( alg_wc_export_get_day( 'Y-m-', 'first day of previous month' ) . alg_wc_export_get_day( 'd' ), alg_wc_export_get_day( 'Y-m-d', 'last day of previous month' ) ),
			),
			'same_days_last_year'  => array(
				'title'      => __( 'Same days last year', 'export-woocommerce' ),
				'start_date' => alg_wc_export_get_day( 'Y-m-01', '-1 year' ),
				'end_date'   => alg_wc_export_get_day( 'Y-m-d', '-1 year' ),
			),
			'last_year'            => array(
				'title'      => __( 'Last year', 'export-woocommerce' ),
				'start_date' => alg_wc_export_get_day( 'Y-01-01', '-1 year' ),
				'end_date'   => alg_wc_export_get_day( 'Y-12-31', '-1 year' ),
			),
			'yesterday'            => array(
				'title'      => __( 'Yesterday', 'export-woocommerce' ),
				'start_date' => alg_wc_export_get_day( 'Y-m-d', '-1 day' ),
				'end_date'   => alg_wc_export_get_day( 'Y-m-d', '-1 day' ),
			),
			'today'                => array(
				'title'      => __( 'Today', 'export-woocommerce' ),
				'start_date' => alg_wc_export_get_day( 'Y-m-d' ),
				'end_date'   => alg_wc_export_get_day( 'Y-m-d' ),
			),
		);
	}
}

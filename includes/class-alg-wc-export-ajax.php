<?php
/**
 * Export WooCommerce - AJAX Class
 *
 * @version 3.0.0
 * @since   2.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Export
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Export_AJAX' ) ) :

	/**
	 * Alg_WC_Export_AJAX class.
	 *
	 * @version 3.0.0
	 * @since   2.0.0
	 */
	class Alg_WC_Export_AJAX {

		/**
		 * Constructor.
		 *
		 * @version 3.0.0
		 * @since   2.0.0
		 */
		public function __construct() {
			// Preview on the settings pages.
			add_action( 'wp_ajax_alg_wc_export_admin_preview', array( $this, 'preview' ) );

			// Dates of a range.
			add_action( 'wp_ajax_alg_wc_export_admin_product_change_date_filter', array( $this, 'change_date_filter' ) );

			// Download in steps.
			add_action( 'wp_ajax_alg_wc_export_job_start', array( $this, 'job_start' ) );
			add_action( 'wp_ajax_alg_wc_export_job_step', array( $this, 'job_step' ) );
			add_action( 'admin_init', array( $this, 'job_download' ) );
		}

		/**
		 * Stop if the user cannot export or the nonce is wrong.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function check_request() {
			if ( ! alg_wc_export_current_user_can_export() ) {
				wp_send_json_error( array( 'message' => alg_wc_export_get_no_access_text() ), 403 );
			}
			if ( ! check_ajax_referer( 'alg-wc-export-ajax-nonce', 'nonce', false ) ) {
				wp_send_json_error( array( 'message' => __( 'This page is too old. Please reload it and try again.', 'export-woocommerce' ) ), 403 );
			}
		}

		/**
		 * Get the tool ID of the request.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return string
		 */
		public function get_tool_id() {
			$tool_id = ( isset( $_POST['tool'] ) ? sanitize_text_field( wp_unslash( $_POST['tool'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$tools   = alg_wc_export_get_export_tools_data();
			if ( ! isset( $tools[ $tool_id ] ) ) {
				wp_send_json_error( array( 'message' => __( 'Unknown export.', 'export-woocommerce' ) ), 400 );
			}
			return $tool_id;
		}

		/**
		 * One page of the data, as a table.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function preview() {
			$this->check_request();
			$page = ( isset( $_POST['page'] ) ? absint( $_POST['page'] ) : 1 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			wp_send_json_success( wp_kses_post( alg_wc_export()->core->export( $this->get_tool_id(), true, $page ) ) );
		}

		/**
		 * The first and last day of a range.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function change_date_filter() {
			$this->check_request();
			$value  = ( isset( $_POST['value'] ) ? sanitize_text_field( wp_unslash( $_POST['value'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$ranges = alg_wc_export_get_ranges();
			wp_send_json(
				array(
					'start_date' => ( isset( $ranges[ $value ] ) ? $ranges[ $value ]['start_date'] : '' ),
					'end_date'   => ( isset( $ranges[ $value ] ) ? $ranges[ $value ]['end_date'] : '' ),
				)
			);
		}

		/**
		 * Start a download in steps.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function job_start() {
			$this->check_request();
			$tool_id = $this->get_tool_id();

			// The dates and the text of the download link.
			// phpcs:disable WordPress.Security.NonceVerification.Missing
			foreach ( array( 'start_date', 'end_date', 'range' ) as $key ) {
				if ( isset( $_POST[ $key ] ) ) {
					$_GET[ $key ] = sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
				}
			}
			$format = ( isset( $_POST['format'] ) ? sanitize_key( $_POST['format'] ) : 'csv' );
			// phpcs:enable WordPress.Security.NonceVerification.Missing

			$state = Alg_WC_Export_Job::start( $tool_id, $format, alg_wc_export()->core->get_request_args( $tool_id ) );
			if ( is_wp_error( $state ) ) {
				wp_send_json_error( array( 'message' => $state->get_error_message() ) );
			}
			Alg_WC_Export_Job::save( $state );
			wp_send_json_success( array( 'id' => $state['id'] ) );
		}

		/**
		 * Next step of a download.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function job_step() {
			$this->check_request();
			$id    = ( isset( $_POST['id'] ) ? sanitize_key( $_POST['id'] ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$state = Alg_WC_Export_Job::load( $id );
			if ( ! $state ) {
				wp_send_json_error( array( 'message' => __( 'The export was not found. Please start again.', 'export-woocommerce' ) ) );
			}

			alg_wc_export_set_time_limit();

			if ( ! $state['done'] ) {
				$state = Alg_WC_Export_Job::step( $state );
				Alg_WC_Export_Job::save( $state );
				if ( ! $state['done'] ) {
					wp_send_json_success( array( 'progress' => (int) min( 99, floor( 100 * $state['offset'] / max( 1, $state['total'] ) ) ) ) );
				}
			}

			Alg_WC_Export_Job::finish( $state );
			wp_send_json_success(
				array(
					'progress' => 100,
					'url'      => add_query_arg(
						array(
							'alg_wc_export_file_download' => $state['id'],
							'nonce'                       => wp_create_nonce( 'alg-wc-export-ajax-nonce' ),
						),
						alg_wc_export()->admin_pages->get_tool_url()
					),
				)
			);
		}

		/**
		 * Send the finished file.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function job_download() {
			if ( ! isset( $_GET['alg_wc_export_file_download'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				return;
			}
			if ( ! alg_wc_export_current_user_can_export() ) {
				wp_die( esc_html( alg_wc_export_get_no_access_text() ), '', array( 'response' => 403 ) );
			}
			check_admin_referer( 'alg-wc-export-ajax-nonce', 'nonce' );

			$state   = Alg_WC_Export_Job::load( sanitize_key( $_GET['alg_wc_export_file_download'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$path    = ( $state ? Alg_WC_Export_Job::get_path( $state['id'], $state['format'] ) : '' );
			$formats = Alg_WC_Export_Job::get_formats();
			if ( ! $state || ! is_file( $path ) || ! isset( $formats[ $state['format'] ] ) ) {
				wp_die( esc_html__( 'File not found. Please export again.', 'export-woocommerce' ), '', array( 'response' => 404 ) );
			}
			wp_delete_file( Alg_WC_Export_Job::get_path( $state['id'], 'state' ) );
			Alg_WC_Export_File::send( $path, $state['tool'] . '.' . $state['format'], $formats[ $state['format'] ]['type'] );
		}
	}

endif;

return new Alg_WC_Export_AJAX();

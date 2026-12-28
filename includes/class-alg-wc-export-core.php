<?php
/**
 * Export WooCommerce - Core Class
 *
 * @version 3.0.0
 * @since   1.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Export
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Export_Core' ) ) :

	/**
	 * Alg_WC_Export_Core class.
	 *
	 * @version 3.0.0
	 * @since   1.0.0
	 */
	class Alg_WC_Export_Core {

		/**
		 * Exporters.
		 *
		 * @since 3.0.0
		 *
		 * @var array
		 */
		public $exporters = array();

		/**
		 * Constructor.
		 *
		 * @version 3.0.0
		 * @since   1.0.0
		 */
		public function __construct() {
			add_action( 'init', array( $this, 'export_csv' ) );
			add_action( 'init', array( $this, 'export_xml' ) );
		}

		/**
		 * Get the exporter of a tool.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $tool_id Tool ID.
		 *
		 * @return object
		 */
		public function get_exporter( $tool_id ) {
			$files = array(
				'customers'             => 'customers',
				'customers_from_orders' => 'customers',
				'orders'                => 'orders',
				'orders_items'          => 'orders',
				'products'              => 'products',
			);
			if ( ! isset( $files[ $tool_id ] ) ) {
				/**
				 * Filters the exporter of an added tool.
				 *
				 * @since 3.0.0
				 *
				 * @param object|null $exporter Exporter with `get_export_columns()` and `get_export_rows()`.
				 * @param string      $tool_id  Tool ID.
				 */
				return apply_filters( 'alg_wc_export_exporter', null, $tool_id );
			}
			$file = $files[ $tool_id ];
			if ( ! isset( $this->exporters[ $file ] ) ) {
				$this->exporters[ $file ] = require plugin_dir_path( __FILE__ ) . 'exporters/class-alg-wc-export-' . $file . '-exporter.php';
			}
			return $this->exporters[ $file ];
		}

		/**
		 * Get the data of an export: the titles and all rows.
		 *
		 * @version 3.0.0
		 * @since   1.0.0
		 *
		 * @param string $tool_id     Tool ID.
		 * @param bool   $attach_html Whether to return one page of the data as HTML.
		 * @param int    $page        Page number.
		 * @param int    $start       Start offset.
		 * @param bool   $is_ajax     Whether to return one block, from the start offset.
		 *
		 * @return array|string
		 */
		public function export( $tool_id, $attach_html = false, $page = 1, $start = 0, $is_ajax = false ) {
			$tools = alg_wc_export_get_export_tools_data();
			if ( ! isset( $tools[ $tool_id ] ) ) {
				return array();
			}

			alg_wc_export_set_time_limit();

			$page       = max( 1, (int) $page );
			$exporter   = $this->get_exporter( $tool_id );
			$columns    = $exporter->get_export_columns( $tool_id );
			$block_size = alg_wc_export_get_block_size();
			$offset     = ( $is_ajax ? (int) $start : ( $attach_html ? ( $page - 1 ) * $block_size : 0 ) );
			$memory     = array();
			$data       = array();
			do {
				$block   = $exporter->get_export_rows( $tool_id, $columns, $offset, $block_size, $memory );
				$data    = array_merge( $data, $block['rows'] );
				$offset += $block_size;
			} while ( ! $attach_html && ! $is_ajax && $block['count'] > 0 && $offset < $block['total'] );

			if ( method_exists( $exporter, 'finish_row' ) ) {
				foreach ( $data as $i => $row ) {
					$data[ $i ] = $exporter->finish_row( $row, $memory );
				}
			}

			if ( ! $attach_html ) {
				$text = $this->get_text_filter();
				if ( '' !== $text ) {
					$data = array_values(
						array_filter(
							$data,
							function ( $row ) use ( $text ) {
								return Alg_WC_Export_Job::has_text( $row, $text );
							}
						)
					);
				}
			}

			if ( $page <= 1 || ! $is_ajax ) {
				array_unshift( $data, wp_list_pluck( $columns, 'title' ) );
			}

			if ( $attach_html ) {
				$data = (
					'<div class="paginate-ajax-alg-preview">' .
						paginate_links(
							array(
								'total'   => (int) ceil( $block['total'] / $block_size ),
								'current' => $page,
								'base'    => '#%#%', // Links like "#3".
							)
						) .
					'</div>' .
					alg_wc_export_get_table_html(
						$data,
						array(
							'table_class' => 'widefat striped',
							'escape'      => true,
						)
					)
				);
			}

			/**
			 * Filters the data of an export.
			 *
			 * @since 1.0.0
			 *
			 * @param array|string $data    Data: the titles and the rows.
			 * @param string       $tool_id Tool ID.
			 */
			return apply_filters( 'alg_export_data', $data, $tool_id );
		}

		/**
		 * Get the text filter of the current request.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return string
		 */
		public function get_text_filter() {
			return ( isset( $_REQUEST['alg_export_filter_all_columns'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['alg_export_filter_all_columns'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}

		/**
		 * Get the arguments of the export in the current request.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $tool_id Tool ID.
		 *
		 * @return array
		 */
		public function get_request_args( $tool_id ) {
			/**
			 * Filters the arguments of an export that a user starts.
			 *
			 * @since 3.0.0
			 *
			 * @param array  $args    See `Alg_WC_Export_Job::start()`.
			 * @param string $tool_id Tool ID.
			 */
			return apply_filters(
				'alg_wc_export_request_args',
				array(
					'dates' => alg_wc_export_get_date_range( $tool_id ),
					'text'  => $this->get_text_filter(),
				),
				$tool_id
			);
		}

		/**
		 * Get the download address of an export.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $tool_id Tool ID.
		 * @param string $format  File format.
		 * @param array  $args    More arguments: `start_date`, `end_date`, `range`, `alg_export_filter_all_columns`.
		 *
		 * @return string
		 */
		public function get_download_url( $tool_id, $format, $args = array() ) {
			$keys = array(
				'csv' => 'alg_export',
				'xml' => 'alg_export_xml',
			);
			$url  = (
				isset( $keys[ $format ] ) ?
				array( $keys[ $format ] => $tool_id ) :
				array(
					'alg_export' => $tool_id,
					'format'     => $format,
				)
			);
			return add_query_arg( array_map( 'rawurlencode', array_filter( array_merge( $url, $args ), 'strlen' ) ), home_url( '/' ) );
		}

		/**
		 * Export XML.
		 *
		 * @version 3.0.0
		 * @since   1.0.0
		 */
		public function export_xml() {
			if ( isset( $_GET['alg_export_xml'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$this->download( sanitize_text_field( wp_unslash( $_GET['alg_export_xml'] ) ), 'xml' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			}
		}

		/**
		 * Export CSV (or another format, that is added by the Pro version).
		 *
		 * @version 3.0.0
		 * @since   1.0.0
		 */
		public function export_csv() {
			if ( isset( $_GET['alg_export'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$this->download(
					sanitize_text_field( wp_unslash( $_GET['alg_export'] ) ), // phpcs:ignore WordPress.Security.NonceVerification.Recommended
					( isset( $_GET['format'] ) ? sanitize_key( $_GET['format'] ) : 'csv' ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				);
			}
		}

		/**
		 * Send an export to the browser.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $tool_id Tool ID.
		 * @param string $format  File format.
		 */
		public function download( $tool_id, $format ) {
			$tools   = alg_wc_export_get_export_tools_data();
			$formats = Alg_WC_Export_Job::get_formats();
			if ( ! isset( $tools[ $tool_id ], $formats[ $format ] ) ) {
				return;
			}

			if ( ! alg_wc_export_current_user_can_export() ) {
				if ( is_user_logged_in() ) {
					wp_die( esc_html( alg_wc_export_get_no_access_text() ), '', array( 'response' => 403 ) );
				}
				return;
			}

			alg_wc_export_set_time_limit();

			$file = Alg_WC_Export_Job::run( $tool_id, $format, $this->get_request_args( $tool_id ) );
			if ( is_wp_error( $file ) ) {
				wp_die( esc_html( $file->get_error_message() ) );
			}
			Alg_WC_Export_File::send( $file['path'], $tool_id . '.' . $format, $formats[ $format ]['type'] );
		}
	}

endif;

return new Alg_WC_Export_Core();

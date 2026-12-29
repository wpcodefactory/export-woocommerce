<?php
/**
 * Export WooCommerce - Job Class
 *
 * Makes an export file in steps, so that the number of rows does not matter.
 *
 * @version 3.0.0
 * @since   3.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Export
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Export_Job' ) ) :

	/**
	 * Alg_WC_Export_Job class.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	class Alg_WC_Export_Job {

		/**
		 * Arguments of the export that is running now.
		 *
		 * @since 3.0.0
		 *
		 * @var array
		 */
		public static $current = array();

		/**
		 * Get the file formats.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return array
		 */
		public static function get_formats() {
			/**
			 * Filters the file formats.
			 *
			 * @since 3.0.0
			 *
			 * @param array $formats Format => title, content type and writer. The writer gets the path, columns, rows (iterable) and the tool ID.
			 */
			return apply_filters(
				'alg_wc_export_formats',
				array(
					'csv' => array(
						'title'  => __( 'Download CSV', 'export-woocommerce' ),
						'type'   => 'text/csv; charset=utf-8',
						'writer' => array( __CLASS__, 'write_csv' ),
					),
					'xml' => array(
						'title'  => __( 'Download XML', 'export-woocommerce' ),
						'type'   => 'text/xml; charset=utf-8',
						'writer' => array( __CLASS__, 'write_xml' ),
					),
				)
			);
		}

		/**
		 * Start an export.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $tool_id Tool ID.
		 * @param string $format  File format.
		 * @param array  $args    `dates` (start and end), `text` (only rows with this text), `options` (option => value, only for this export).
		 *
		 * @return array|WP_Error State.
		 */
		public static function start( $tool_id, $format, $args = array() ) {
			$tools   = alg_wc_export_get_export_tools_data();
			$formats = self::get_formats();
			if ( ! isset( $tools[ $tool_id ], $formats[ $format ] ) ) {
				return new WP_Error( 'alg_wc_export_unknown', __( 'Unknown export.', 'export-woocommerce' ) );
			}

			self::$current = $args;
			$state         = array(
				'id'      => strtolower( wp_generate_password( 40, false ) ),
				'user'    => get_current_user_id(),
				'tool'    => $tool_id,
				'format'  => $format,
				'args'    => $args,
				'columns' => alg_wc_export()->core->get_exporter( $tool_id )->get_export_columns( $tool_id ),
				'offset'  => 0,
				'total'   => 0,
				'rows'    => 0,
				'memory'  => array(),
				'done'    => false,
			);
			self::$current = array();

			if ( false === file_put_contents( self::get_path( $state['id'], 'rows' ), '' ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
				return new WP_Error( 'alg_wc_export_folder', __( 'The export file cannot be saved: the uploads folder is not writable.', 'export-woocommerce' ) );
			}
			return $state;
		}

		/**
		 * Read the next block.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array $state State.
		 *
		 * @return array State.
		 */
		public static function step( $state ) {
			self::$current = $state['args'];

			$block_size = alg_wc_export_get_block_size();
			$block      = alg_wc_export()->core->get_exporter( $state['tool'] )->get_export_rows(
				$state['tool'],
				$state['columns'],
				$state['offset'],
				$block_size,
				$state['memory']
			);

			$lines = '';
			foreach ( $block['rows'] as $row ) {
				$lines .= wp_json_encode( array_map( 'alg_wc_export_to_string', array_values( $row ) ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE ) . "\n";
			}
			file_put_contents( self::get_path( $state['id'], 'rows' ), $lines, FILE_APPEND ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents

			$state['offset'] += $block_size;
			$state['total']   = $block['total'];
			$state['rows']   += count( $block['rows'] );
			$state['done']    = ( 0 === $block['count'] || $state['offset'] >= $block['total'] );
			if ( $state['done'] && '' !== (string) ( $state['args']['text'] ?? '' ) ) {
				$state['rows'] = iterator_count( self::get_rows( $state ) ); // Only the rows that get into the file.
			}
			self::$current = array();
			return $state;
		}

		/**
		 * Make the file.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array $state State.
		 *
		 * @return string Path of the file.
		 */
		public static function finish( $state ) {
			self::$current = $state['args'];

			$columns = $state['columns'];
			$rows    = self::get_rows( $state );

			// Filters for the whole data.
			if (
				has_filter( 'alg_export_data' ) ||
				has_filter( 'alg_export_data_' . $state['format'] )
			) {
				$data = array_merge( array( wp_list_pluck( $columns, 'title' ) ), iterator_to_array( $rows, false ) );
				$data = apply_filters( 'alg_export_data', $data, $state['tool'] );
				$data = (array) apply_filters( 'alg_export_data_' . $state['format'], $data, $state['tool'] );

				$titles = array_values( (array) array_shift( $data ) );
				$new    = array();
				foreach ( $titles as $i => $title ) {
					$column          = ( $columns[ $i ] ?? array( 'id' => 'column-' . ( $i + 1 ) ) );
					$column['title'] = $title;
					$new[]           = $column;
				}
				$columns = $new;
				$rows    = $data;
			}

			$formats = self::get_formats();
			$path    = self::get_path( $state['id'], $state['format'] );
			call_user_func( $formats[ $state['format'] ]['writer'], $path, $columns, $rows, $state['tool'] );
			unset( $rows );

			wp_delete_file( self::get_path( $state['id'], 'rows' ) );
			self::$current = array();
			return $path;
		}

		/**
		 * Make a file at once.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $tool_id Tool ID.
		 * @param string $format  File format.
		 * @param array  $args    See `start()`.
		 *
		 * @return array|WP_Error `path` and `rows`.
		 */
		public static function run( $tool_id, $format, $args = array() ) {
			$state = self::start( $tool_id, $format, $args );
			if ( is_wp_error( $state ) ) {
				return $state;
			}
			while ( ! $state['done'] ) {
				$state = self::step( $state );
			}
			return array(
				'path' => self::finish( $state ),
				'rows' => $state['rows'],
			);
		}

		/**
		 * Read the saved rows one by one.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array $state State.
		 *
		 * @return Generator
		 */
		public static function get_rows( $state ) {
			$exporter = alg_wc_export()->core->get_exporter( $state['tool'] );
			$text     = (string) ( $state['args']['text'] ?? '' );
			$file     = fopen( self::get_path( $state['id'], 'rows' ), 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
			while ( $file && false !== ( $line = fgets( $file ) ) ) { // phpcs:ignore Generic.CodeAnalysis.AssignmentInCondition.FoundInWhileCondition
				$row = json_decode( $line, true );
				if ( ! is_array( $row ) ) {
					continue;
				}
				if ( method_exists( $exporter, 'finish_row' ) ) {
					$row = $exporter->finish_row( $row, $state['memory'] );
				}
				if ( '' === $text || self::has_text( $row, $text ) ) {
					yield $row;
				}
			}
			if ( $file ) {
				fclose( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
			}
		}

		/**
		 * Check if a row has a text.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array  $row  Row.
		 * @param string $text Text.
		 *
		 * @return bool
		 */
		public static function has_text( $row, $text ) {
			foreach ( $row as $value ) {
				if ( false !== mb_stripos( alg_wc_export_to_string( $value ), $text ) ) {
					return true;
				}
			}
			return false;
		}

		/**
		 * Write a CSV file.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string   $path    Path.
		 * @param array    $columns Columns.
		 * @param iterable $rows    Rows.
		 */
		public static function write_csv( $path, $columns, $rows ) {
			$file = fopen( $path, 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
			fwrite( $file, Alg_WC_Export_File::get_csv_start() . Alg_WC_Export_File::get_csv_line( wp_list_pluck( $columns, 'title' ) ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
			foreach ( $rows as $row ) {
				fwrite( $file, Alg_WC_Export_File::get_csv_line( $row ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
			}
			fclose( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		}

		/**
		 * Write an XML file.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string   $path    Path.
		 * @param array    $columns Columns.
		 * @param iterable $rows    Rows.
		 */
		public static function write_xml( $path, $columns, $rows ) {
			$names = Alg_WC_Export_File::get_xml_names( wp_list_pluck( $columns, 'title' ), wp_list_pluck( $columns, 'id' ) );
			$file  = fopen( $path, 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
			fwrite( $file, Alg_WC_Export_File::get_xml_start() ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
			foreach ( $rows as $row ) {
				fwrite( $file, Alg_WC_Export_File::get_xml_item( $row, $names ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
			}
			fwrite( $file, Alg_WC_Export_File::get_xml_end() ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
			fclose( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		}

		/**
		 * Get the path of a file of a job.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $id        Job ID.
		 * @param string $extension Extension.
		 *
		 * @return string
		 */
		public static function get_path( $id, $extension ) {
			return Alg_WC_Export_File::get_temp_dir() . $id . '.' . $extension;
		}

		/**
		 * Save the state between two requests.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array $state State.
		 */
		public static function save( $state ) {
			file_put_contents( self::get_path( $state['id'], 'state' ), wp_json_encode( $state ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}

		/**
		 * Load the state of the current user's export.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $id Job ID.
		 * @param int    $user_id User of the job, by default the current user.
		 *
		 * @return array|false
		 */
		public static function load( $id, $user_id = null ) {
			if ( ! preg_match( '/^[a-z0-9]{40}$/', $id ) || ! is_file( self::get_path( $id, 'state' ) ) ) {
				return false;
			}
			$state = json_decode( file_get_contents( self::get_path( $id, 'state' ) ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			return ( is_array( $state ) && ( null === $user_id ? get_current_user_id() : $user_id ) === (int) $state['user'] ? $state : false );
		}

		/**
		 * Get the first rows for the screen.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $tool_id Tool ID.
		 * @param int    $limit   Number of rows.
		 * @param array  $args    See `start()`.
		 *
		 * @return array `titles`, `rows`, `total` (orders, customers or products) and `is_all` (nothing was left out).
		 */
		public static function preview( $tool_id, $limit, $args = array() ) {
			self::$current = $args;

			$exporter   = alg_wc_export()->core->get_exporter( $tool_id );
			$columns    = $exporter->get_export_columns( $tool_id );
			$text       = (string) ( $args['text'] ?? '' );
			$needs_all  = ( method_exists( $exporter, 'needs_all_blocks' ) && $exporter->needs_all_blocks( $tool_id, $columns ) );
			$block_size = ( $needs_all || '' !== $text ? alg_wc_export_get_block_size() : $limit );
			$memory     = array();
			$rows       = array();
			$offset     = 0;
			do {
				$block   = $exporter->get_export_rows( $tool_id, $columns, $offset, $block_size, $memory );
				$offset += $block_size;
				foreach ( $block['rows'] as $row ) {
					if ( count( $rows ) <= $limit && ( '' === $text || self::has_text( $row, $text ) ) ) {
						$rows[] = $row;
					}
				}
				$is_done = ( 0 === $block['count'] || $offset >= $block['total'] );
			} while ( ! $is_done && ( $needs_all || count( $rows ) <= $limit ) );

			$is_all = ( $is_done && count( $rows ) <= $limit );
			$rows   = array_slice( $rows, 0, $limit );
			if ( method_exists( $exporter, 'finish_row' ) ) {
				foreach ( $rows as $i => $row ) {
					$rows[ $i ] = $exporter->finish_row( $row, $memory );
				}
			}

			$data          = apply_filters( 'alg_export_data', array_merge( array( wp_list_pluck( $columns, 'title' ) ), $rows ), $tool_id );
			self::$current = array();
			return array(
				'titles' => (array) array_shift( $data ),
				'rows'   => $data,
				'total'  => $block['total'],
				'is_all' => $is_all,
			);
		}
	}

endif;

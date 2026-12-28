<?php
/**
 * Export WooCommerce - File Class
 *
 * Writes rows as CSV or XML, and looks after the temporary files.
 *
 * @version 3.0.0
 * @since   3.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Export
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Export_File' ) ) :

	/**
	 * Alg_WC_Export_File class.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	class Alg_WC_Export_File {

		/**
		 * UTF-8 BOM.
		 *
		 * @since 3.0.0
		 */
		const BOM = "\xEF\xBB\xBF";

		/**
		 * Get the start of a CSV file.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return string
		 */
		public static function get_csv_start() {
			return ( 'yes' === alg_wc_export_get_option( 'alg_export_csv_add_utf_8_bom', 'yes' ) ? self::BOM : '' );
		}

		/**
		 * Get one CSV line.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array $row Row.
		 *
		 * @return string
		 */
		public static function get_csv_line( $row ) {
			$wrap     = (string) alg_wc_export_get_option( 'alg_export_csv_wrap', '' );
			$sep      = (string) alg_wc_export_get_option( 'alg_export_csv_separator', ',' );
			$standard = alg_wc_export_get_flag( 'alg_export_csv_standard' );
			$formulas = alg_wc_export_get_flag( 'alg_export_csv_escape_formulas' );
			$line     = array();
			foreach ( $row as $value ) {
				$value = alg_wc_export_to_string( $value );
				if ( $formulas ) {
					$value = self::escape_formula( $value );
				}
				$line[] = ( $standard ? self::quote( $value, $sep, $wrap ) : self::quote_classic( $value, $wrap ) );
			}
			return $wrap . implode( $wrap . $sep . $wrap, $line ) . $wrap . PHP_EOL;
		}

		/**
		 * Quote a value so that every program reads it back as it was.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $value Value.
		 * @param string $sep   Separator.
		 * @param string $wrap  Wrap.
		 *
		 * @return string
		 */
		public static function quote( $value, $sep, $wrap ) {
			if ( '"' === $wrap ) {
				return str_replace( '"', '""', $value );
			}
			if (
				false !== strpbrk( $value, "\"\r\n" ) ||
				( '' !== $sep && false !== strpos( $value, $sep ) )
			) {
				return '"' . str_replace( '"', '""', $value ) . '"';
			}
			return $value;
		}

		/**
		 * Quote a value the way versions before 3.0.0 did: commas become spaces.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $value Value.
		 * @param string $wrap  Wrap.
		 *
		 * @return string
		 */
		public static function quote_classic( $value, $wrap ) {
			if ( ! empty( $value ) && preg_match( '/[",\r\n]/', $value ) ) {
				// Normalize line breaks to a single newline character; remove comma.
				$value = str_replace( array( "\r\n", "\r", ',' ), array( "\n", '', ' ' ), $value );

				// Escape double quotes by doubling them.
				$value = str_replace( '"', '""', $value );

				if ( '"' !== $wrap ) {
					// Enclose the string in double quotes.
					$value = '"' . $value . '"';
				}
			}
			return $value;
		}

		/**
		 * Stop spreadsheet programs from running a text as a formula.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $value Value.
		 *
		 * @return string
		 */
		public static function escape_formula( $value ) {
			return (
				'' !== $value && ! is_numeric( $value ) && in_array( $value[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ?
				"'" . $value :
				$value
			);
		}

		/**
		 * Get the XML element names of the columns.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array $titles     Column titles.
		 * @param array $column_ids Column IDs, used for titles that cannot be an XML name (for example not Latin).
		 *
		 * @return array
		 */
		public static function get_xml_names( $titles, $column_ids = array() ) {
			$names = array();
			foreach ( array_values( $titles ) as $i => $title ) {
				$name = sanitize_title_with_dashes( alg_wc_export_to_string( $title ) );
				if ( ! preg_match( '/^[a-z_][a-z0-9_.-]*$/', $name ) ) {
					$name = ( isset( $column_ids[ $i ] ) ? sanitize_key( $column_ids[ $i ] ) : '' );
				}
				$names[] = ( preg_match( '/^[a-z_][a-z0-9_.-]*$/', $name ) ? $name : 'column-' . ( $i + 1 ) );
			}
			return $names;
		}

		/**
		 * Get the start of an XML file.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return string
		 */
		public static function get_xml_start() {
			return '<?xml version = "1.0" encoding = "utf-8" ?>' . PHP_EOL . '<root>' . PHP_EOL;
		}

		/**
		 * Get one XML item.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array $row   Row.
		 * @param array $names Element names.
		 *
		 * @return string
		 */
		public static function get_xml_item( $row, $names ) {
			$xml = '<item>' . PHP_EOL;
			foreach ( array_values( $row ) as $i => $value ) {
				$name  = ( $names[ $i ] ?? 'column-' . ( $i + 1 ) );
				$value = esc_xml( self::clean_xml_text( alg_wc_export_to_string( $value ) ) );
				$xml  .= "\t" . '<' . $name . '>' . $value . '</' . $name . '>' . PHP_EOL;
			}
			return $xml . '</item>' . PHP_EOL;
		}

		/**
		 * Get the end of an XML file.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return string
		 */
		public static function get_xml_end() {
			return '</root>';
		}

		/**
		 * Remove characters that are not allowed in XML.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $text Text.
		 *
		 * @return string
		 */
		public static function clean_xml_text( $text ) {
			return (string) preg_replace(
				'/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u',
				'',
				wp_check_invalid_utf8( $text, true )
			);
		}

		/**
		 * Get the folder for temporary files. Creates and protects it, and removes files that are older than a day.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return string Path with a trailing slash.
		 */
		public static function get_temp_dir() {
			static $result = null;
			if ( null !== $result ) {
				return $result;
			}
			$upload_dir = wp_upload_dir( null, false );
			$dir        = trailingslashit( $upload_dir['basedir'] ) . 'alg_wc_export_temp/';
			self::protect_dir( $dir );
			if ( ! wp_is_writable( $dir ) ) {
				$result = trailingslashit( get_temp_dir() );
				return $result;
			}
			foreach ( (array) glob( $dir . '*.*' ) as $file ) {
				if (
					'index.html' !== basename( $file ) &&
					is_file( $file ) &&
					filemtime( $file ) < time() - DAY_IN_SECONDS
				) {
					wp_delete_file( $file );
				}
			}
			$result = $dir;
			return $result;
		}

		/**
		 * Create a folder that the web server does not show.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $dir Path with a trailing slash.
		 */
		public static function protect_dir( $dir ) {
			wp_mkdir_p( $dir );
			$files = array(
				'.htaccess'  => "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n",
				'index.html' => '',
			);
			foreach ( $files as $name => $content ) {
				if ( ! file_exists( $dir . $name ) && wp_is_writable( $dir ) ) {
					file_put_contents( $dir . $name, $content ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
				}
			}
		}

		/**
		 * Send a file to the browser, delete it and stop.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $path Path of the file.
		 * @param string $name File name for the user.
		 * @param string $type Content type.
		 */
		public static function send( $path, $name, $type ) {
			while ( ob_get_level() > 0 && ob_end_clean() ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedWhile
				// Nothing that other plugins have printed may get into the file.
			}
			nocache_headers();
			header( 'Content-Disposition: attachment; filename=' . sanitize_file_name( $name ) );
			header( 'Content-Type: ' . $type );
			header( 'Content-Description: File Transfer' );
			header( 'X-Content-Type-Options: nosniff' );
			if ( 'yes' === get_option( 'alg_export_csv_send_content_length_header', 'yes' ) ) {
				header( 'Content-Length: ' . filesize( $path ) );
			}
			ignore_user_abort( true );
			readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
			wp_delete_file( $path );
			die();
		}
	}

endif;

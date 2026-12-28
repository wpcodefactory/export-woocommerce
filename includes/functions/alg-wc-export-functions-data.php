<?php
/**
 * Export WooCommerce - Functions - Data
 *
 * Shared helpers of the exporters: permissions, date ranges, order queries, columns and text.
 *
 * @version 3.0.0
 * @since   3.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Export\Functions
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'alg_wc_export_get_option' ) ) {
	/**
	 * Get an option. An export can have its own value, that is used only for that file.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $option        Option name.
	 * @param mixed  $default_value Default value.
	 *
	 * @return mixed
	 */
	function alg_wc_export_get_option( $option, $default_value = false ) {
		return (
			isset( Alg_WC_Export_Job::$current['options'][ $option ] ) ?
			Alg_WC_Export_Job::$current['options'][ $option ] :
			get_option( $option, $default_value )
		);
	}
}

if ( ! function_exists( 'alg_wc_export_get_flag' ) ) {
	/**
	 * Get a yes/no option that is on for new stores, and off for stores that used the plugin before version 3.0.0.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $option Option name.
	 *
	 * @return bool
	 */
	function alg_wc_export_get_flag( $option ) {
		return ( 'yes' === alg_wc_export_get_option( $option, alg_wc_export_get_flag_default() ) );
	}
}

if ( ! function_exists( 'alg_wc_export_get_flag_default' ) ) {
	/**
	 * Get the default of the options that change the content of the files.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return string `yes` for new stores, `no` for stores that used the plugin before.
	 */
	function alg_wc_export_get_flag_default() {
		return ( 'yes' === get_option( 'alg_wc_export_is_new_store', 'no' ) ? 'yes' : 'no' );
	}
}

if ( ! function_exists( 'alg_wc_export_get_user_capability' ) ) {
	/**
	 * Get the capability that is needed to download data. An empty option means administrators only.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return string
	 */
	function alg_wc_export_get_user_capability() {
		$capability = trim( (string) get_option( 'alg_export_csv_xml_user_capability', 'manage_options' ) );
		return ( '' === $capability ? 'manage_options' : $capability );
	}
}

if ( ! function_exists( 'alg_wc_export_current_user_can_export' ) ) {
	/**
	 * Check if the current user can download data.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return bool
	 */
	function alg_wc_export_current_user_can_export() {
		return ( is_user_logged_in() && current_user_can( alg_wc_export_get_user_capability() ) );
	}
}

if ( ! function_exists( 'alg_wc_export_get_ranges' ) ) {
	/**
	 * Get all date ranges.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return array
	 */
	function alg_wc_export_get_ranges() {
		return array_merge(
			alg_wc_export_get_reports_standard_ranges(),
			alg_wc_export_get_reports_custom_ranges()
		);
	}
}

if ( ! function_exists( 'alg_wc_export_get_saved_date_range' ) ) {
	/**
	 * Get the date range that is saved in the settings of a tool ("Date Filter").
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $tool_id Tool ID.
	 *
	 * @return array Start and end date, empty strings for no limit.
	 */
	function alg_wc_export_get_saved_date_range( $tool_id ) {
		$none = array( '', '' );
		if ( ! in_array( $tool_id, array( 'products', 'customers_from_orders' ), true ) ) {
			return $none;
		}

		$date_filter = alg_wc_export_get_option( 'alg_export_' . $tool_id . '_fields_date_filter', '' );
		if ( empty( $date_filter ) ) {
			return $none;
		}

		if ( 'custom_date_range' === $date_filter ) {
			$start_date = alg_wc_export_get_option( 'alg_export_' . $tool_id . '_fields_from_date', '' );
			$end_date   = alg_wc_export_get_option( 'alg_export_' . $tool_id . '_fields_end_date', '' );
			return ( ! empty( $start_date ) && ! empty( $end_date ) ? array( $start_date, $end_date ) : $none );
		}

		$ranges = alg_wc_export_get_ranges();
		return (
			isset( $ranges[ $date_filter ] ) ?
			array( $ranges[ $date_filter ]['start_date'], $ranges[ $date_filter ]['end_date'] ) :
			$none
		);
	}
}

if ( ! function_exists( 'alg_wc_export_get_date_range' ) ) {
	/**
	 * Get the date range of the current export.
	 *
	 * The range that was picked on the tools page wins over the range that is saved in the settings.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $tool_id Tool ID.
	 *
	 * @return array Start and end date, empty strings for no limit.
	 */
	function alg_wc_export_get_date_range( $tool_id ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$start_date = ( isset( $_GET['start_date'] ) ? sanitize_text_field( wp_unslash( $_GET['start_date'] ) ) : '' );
		$end_date   = ( isset( $_GET['end_date'] ) ? sanitize_text_field( wp_unslash( $_GET['end_date'] ) ) : '' );
		$range      = ( isset( $_GET['range'] ) ? sanitize_text_field( wp_unslash( $_GET['range'] ) ) : '' );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		if ( isset( Alg_WC_Export_Job::$current['dates'] ) ) {
			$dates = Alg_WC_Export_Job::$current['dates'];
		} elseif ( '' !== $start_date || '' !== $end_date ) {
			$dates = array( $start_date, $end_date );
		} elseif ( 'saved' === $range || ( '' === $range && 'products' === $tool_id ) ) {
			$dates = alg_wc_export_get_saved_date_range( $tool_id );
		} elseif ( '' !== $range && isset( alg_wc_export_get_ranges()[ $range ] ) ) {
			$dates = array( alg_wc_export_get_ranges()[ $range ]['start_date'], alg_wc_export_get_ranges()[ $range ]['end_date'] );
		} else {
			$dates = array( '', '' );
		}

		/**
		 * Filters the date range of an export.
		 *
		 * @since 3.0.0
		 *
		 * @param array  $dates   Start and end date.
		 * @param string $tool_id Tool ID.
		 */
		return apply_filters( 'alg_wc_export_date_range', $dates, $tool_id );
	}
}

if ( ! function_exists( 'alg_wc_export_get_date_query' ) ) {
	/**
	 * Get the date query arguments of the current export. Both days are included.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $tool_id Tool ID.
	 *
	 * @return array Empty array when there is no limit.
	 */
	function alg_wc_export_get_date_query( $tool_id ) {
		list( $start_date, $end_date ) = alg_wc_export_get_date_range( $tool_id );

		$date_query = array();
		if ( '' !== (string) $start_date ) {
			$date_query['after'] = $start_date;
		}
		if ( '' !== (string) $end_date ) {
			$date_query['before'] = $end_date;
		}
		if ( empty( $date_query ) ) {
			return array();
		}
		$date_query['inclusive'] = true;

		return array( $date_query );
	}
}

if ( ! function_exists( 'alg_wc_export_use_order_tables' ) ) {
	/**
	 * Check if WooCommerce keeps the orders in its own tables (HPOS).
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return bool
	 */
	function alg_wc_export_use_order_tables() {
		return (
			class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) &&
			\Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled()
		);
	}
}

if ( ! function_exists( 'alg_wc_export_get_statuses' ) ) {
	/**
	 * Get the order statuses that are selected for a tool.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $tool_id Tool ID.
	 *
	 * @return array Statuses with the `wc-` prefix, empty for all.
	 */
	function alg_wc_export_get_statuses( $tool_id ) {
		return array_values( array_filter( (array) alg_wc_export_get_option( 'alg_export_' . $tool_id . '_statuses', array() ) ) );
	}
}

if ( ! function_exists( 'alg_wc_export_get_orders' ) ) {
	/**
	 * Get a block of order IDs, newest first, from the storage that WooCommerce uses.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $tool_id Tool ID.
	 * @param int    $offset  Offset.
	 * @param int    $limit   Number of orders.
	 *
	 * @return array IDs and the total number of orders.
	 */
	function alg_wc_export_get_orders( $tool_id, $offset, $limit ) {
		$statuses   = alg_wc_export_get_statuses( $tool_id );
		$date_query = alg_wc_export_get_date_query( $tool_id );
		$orderby    = array(
			'date' => 'DESC',
			'ID'   => 'DESC',
		);

		if (
			alg_wc_export_use_order_tables() ||
			'yes' === alg_wc_export_get_option( 'alg_wc_export_confirm_hpos', 'no' )
		) {
			$args = array(
				'type'     => 'shop_order',
				'status'   => ( ! empty( $statuses ) ? $statuses : array_keys( wc_get_order_statuses() ) ),
				'limit'    => $limit,
				'offset'   => $offset,
				'orderby'  => $orderby,
				'return'   => 'ids',
				'paginate' => true,
			);
			if ( ! empty( $date_query ) ) {
				$args['date_query'] = $date_query;
			}

			/**
			 * Filters the order query of an export.
			 *
			 * @since 3.0.0
			 *
			 * @param array  $args    Query arguments.
			 * @param string $tool_id Tool ID.
			 */
			$result = wc_get_orders( apply_filters( 'alg_wc_export_orders_query_args', $args, $tool_id ) );
			return array( $result->orders, (int) $result->total );
		}

		$args = array(
			'post_type'      => 'shop_order',
			'post_status'    => ( ! empty( $statuses ) ? $statuses : 'any' ),
			'posts_per_page' => $limit,
			'offset'         => $offset,
			'orderby'        => $orderby,
			'fields'         => 'ids',
		);
		if ( ! empty( $date_query ) ) {
			$args['date_query'] = $date_query;
		}

		/** This filter is documented above. */
		$query = new WP_Query( apply_filters( 'alg_wc_export_orders_query_args', $args, $tool_id ) );
		return array( $query->posts, (int) $query->found_posts );
	}
}

if ( ! function_exists( 'alg_wc_export_get_columns' ) ) {
	/**
	 * Get the standard columns of a tool: selected fields, in the chosen order, with the chosen titles.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $tool_id    Tool ID.
	 * @param array  $all_fields All fields, ID => title.
	 * @param array  $defaults   Default field IDs.
	 *
	 * @return array Field ID => title.
	 */
	function alg_wc_export_get_columns( $tool_id, $all_fields, $defaults ) {
		$fields_ids = array_filter( (array) alg_wc_export_get_option( 'alg_export_' . $tool_id . '_fields', $defaults ) );
		$sorted     = alg_wc_export_get_option( 'alg_export_' . $tool_id . '_fields_sorted', '' );
		$sorted     = ( is_string( $sorted ) ? array_filter( array_map( 'trim', explode( ',', $sorted ) ) ) : array() );
		if ( ! empty( $sorted ) ) {
			$fields_ids = (
				'products' === $tool_id ?
				$sorted : // In this tool the sorted list has always been the full list.
				array_merge( array_intersect( $sorted, $fields_ids ), array_diff( $fields_ids, $sorted ) )
			);
		}

		$titles  = (array) alg_wc_export_get_option( 'alg_export_' . $tool_id . '_fields_titles', array() );
		$columns = array();
		foreach ( $fields_ids as $field_id ) {
			if ( isset( $all_fields[ $field_id ] ) ) {
				$columns[ $field_id ] = (
					isset( $titles[ $field_id ] ) && '' !== trim( (string) $titles[ $field_id ] ) ?
					$titles[ $field_id ] :
					$all_fields[ $field_id ]
				);
			}
		}
		return $columns;
	}
}

if ( ! function_exists( 'alg_wc_export_get_meta_columns' ) ) {
	/**
	 * Get the enabled meta fields of a tool.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $tool_id Tool ID.
	 *
	 * @return array Number => title, value (meta key) and type.
	 */
	function alg_wc_export_get_meta_columns( $tool_id ) {
		$prefix  = 'alg_export_' . $tool_id . '_fields_additional_';
		$columns = array();
		$total   = (int) alg_wc_export_get_option( $prefix . 'total_number', 1 );
		for ( $i = 1; $i <= $total; $i++ ) {
			if ( 'yes' === alg_wc_export_get_option( $prefix . 'enabled_' . $i, 'no' ) ) {
				$columns[ $i ] = array(
					'title' => alg_wc_export_get_option( $prefix . 'title_' . $i, '' ),
					'value' => (string) alg_wc_export_get_option( $prefix . 'value_' . $i, '' ),
					'type'  => alg_wc_export_get_option( $prefix . 'type_' . $i, 'meta' ),
				);
			}
		}
		return $columns;
	}
}

if ( ! function_exists( 'alg_wc_export_to_string' ) ) {
	/**
	 * Make text of any value.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param mixed $value Value.
	 *
	 * @return string
	 */
	function alg_wc_export_to_string( $value ) {
		if ( is_array( $value ) ) {
			return implode( ', ', array_filter( array_map( 'alg_wc_export_to_string', $value ), 'strlen' ) );
		}
		if ( is_object( $value ) && ! method_exists( $value, '__toString' ) ) {
			return (string) wp_json_encode( $value );
		}
		return (string) $value;
	}
}

if ( ! function_exists( 'alg_wc_export_clean_text' ) ) {
	/**
	 * Turn HTML into plain text, if the option is on.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $text Text.
	 *
	 * @return string
	 */
	function alg_wc_export_clean_text( $text ) {
		if ( ! alg_wc_export_get_flag( 'alg_export_strip_html' ) ) {
			return $text;
		}
		$text = preg_replace( '#<br\s*/?>|</(p|div|li|h[1-6]|tr)>#i', "$0\n", (string) $text );
		$text = html_entity_decode( wp_strip_all_tags( strip_shortcodes( $text ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		return trim( preg_replace( "/\n\s*\n+/", "\n", $text ) );
	}
}

if ( ! function_exists( 'alg_wc_export_format_date' ) ) {
	/**
	 * Format a WooCommerce date in the time zone and language of the store.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param WC_DateTime|null $date   Date.
	 * @param string           $format Date format, empty for the format of the store.
	 *
	 * @return string
	 */
	function alg_wc_export_format_date( $date, $format = '' ) {
		return ( $date ? $date->date_i18n( '' !== $format ? $format : get_option( 'date_format' ) ) : '' );
	}
}

if ( ! function_exists( 'alg_wc_export_set_time_limit' ) ) {
	/**
	 * Apply the "Time Limit" option.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	function alg_wc_export_set_time_limit() {
		$time_limit = (int) alg_wc_export_get_option( 'alg_wc_export_time_limit', -1 );
		if ( -1 !== $time_limit ) {
			set_time_limit( $time_limit ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged
		}
	}
}

if ( ! function_exists( 'alg_wc_export_get_block_size' ) ) {
	/**
	 * Get the "Block Size" option.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return int
	 */
	function alg_wc_export_get_block_size() {
		return max( 1, (int) alg_wc_export_get_option( 'alg_wc_export_wp_query_block_size', 1024 ) );
	}
}

if ( ! function_exists( 'alg_wc_export_get_no_access_text' ) ) {
	/**
	 * Get the text for users who may not download data.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return string
	 */
	function alg_wc_export_get_no_access_text() {
		return __( 'Your user role cannot download export files. An administrator can allow it in the export settings: General > User Capability.', 'export-woocommerce' );
	}
}

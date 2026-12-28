<?php
/**
 * Export WooCommerce - Exporter Customers Class
 *
 * @version 3.0.0
 * @since   1.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Export\Exporters
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Export_Customers_Exporter' ) ) :

	/**
	 * Alg_WC_Export_Customers_Exporter class.
	 *
	 * @version 3.0.0
	 * @since   1.0.0
	 */
	class Alg_WC_Export_Customers_Exporter {

		/**
		 * Fields that are known only after all orders have been read.
		 *
		 * @since 3.0.0
		 *
		 * @var array
		 */
		public $period_fields = array(
			'total-spent-period'        => 'total-spent',
			'order-count-period'        => 'order-count',
			'item-count-period'         => 'item-count',
			'customer-first-order-date' => 'first-order',
		);

		/**
		 * Get the columns of an export.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $tool_id Tool ID: `customers` or `customers_from_orders`.
		 *
		 * @return array List of columns, each with `id` and `title`.
		 */
		public function get_export_columns( $tool_id ) {
			$helper  = alg_wc_export()->fields_helper;
			$fields  = (
				'customers' === $tool_id ?
				alg_wc_export_get_columns( $tool_id, $helper->get_customer_export_fields(), $helper->get_customer_export_default_fields_ids() ) :
				alg_wc_export_get_columns( $tool_id, $helper->get_customer_from_order_export_fields(), $helper->get_customer_from_order_export_default_fields_ids() )
			);
			$columns = array();
			foreach ( $fields as $field_id => $title ) {
				$columns[] = array(
					'id'    => $field_id,
					'title' => $title,
				);
			}
			/**
			 * Filters the columns of an export.
			 *
			 * @since 3.0.0
			 *
			 * @param array  $columns Columns: `id` and `title`.
			 * @param string $tool_id Tool ID.
			 */
			return apply_filters( 'alg_wc_export_columns', $columns, $tool_id );
		}

		/**
		 * Check if the rows are complete only after all blocks have been read.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $tool_id Tool ID.
		 * @param array  $columns Columns.
		 *
		 * @return bool
		 */
		public function needs_all_blocks( $tool_id, $columns ) {
			return (
				'customers_from_orders' === $tool_id &&
				array() !== array_intersect( array_keys( $this->period_fields ), wp_list_pluck( $columns, 'id' ) )
			);
		}

		/**
		 * Get a block of rows.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $tool_id Tool ID: `customers` or `customers_from_orders`.
		 * @param array  $columns Columns, see `get_export_columns()`.
		 * @param int    $offset  Offset (in customers or orders).
		 * @param int    $limit   Number of customers or orders.
		 * @param array  $state   Data that is kept between the blocks.
		 *
		 * @return array `rows`, `count` (zero at the end) and `total`.
		 */
		public function get_export_rows( $tool_id, $columns, $offset, $limit, &$state ) {
			return (
				'customers' === $tool_id ?
				$this->get_customers_rows( $columns, $offset, $limit ) :
				$this->get_customers_from_orders_rows( $columns, $offset, $limit, $state )
			);
		}

		/**
		 * Get a block of registered customers.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array $columns Columns.
		 * @param int   $offset  Offset.
		 * @param int   $limit   Limit.
		 *
		 * @return array
		 */
		public function get_customers_rows( $columns, $offset, $limit ) {
			$args = array(
				'number'      => $limit,
				'offset'      => $offset,
				'count_total' => true,
			);

			$user_roles = alg_wc_export_get_option( 'alg_export_customers_user_roles', array( 'customer' ) );
			if ( ! empty( $user_roles ) ) {
				$args['role__in'] = $user_roles;
			}

			$date_query = alg_wc_export_get_date_query( 'customers' );
			if ( ! empty( $date_query ) ) {
				$args['date_query'] = $this->get_users_date_query( $date_query );
			}

			$query = new WP_User_Query( $args );
			$rows  = array();
			$users = $query->get_results();
			foreach ( $users as $i => $customer ) {
				$get = function ( $field_id ) use ( $customer, $offset, $i ) {
					return $this->get_customer_field_value( $field_id, $customer, $offset + $i + 1 );
				};
				$row = array_map( $get, wp_list_pluck( $columns, 'id' ) );

				/** This filter is documented in includes/exporters/class-alg-wc-export-orders-exporter.php */
				$rows[] = apply_filters(
					'alg_wc_export_row',
					$row,
					'customers',
					$columns,
					array(
						'object' => $customer,
						'item'   => null,
						'get'    => $get,
					)
				);
			}

			return array(
				'rows'  => $rows,
				'count' => count( $users ),
				'total' => (int) $query->get_total(),
			);
		}

		/**
		 * WordPress keeps the registration date in UTC: turn the days of the store into UTC.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array $date_query Date query.
		 *
		 * @return array
		 */
		public function get_users_date_query( $date_query ) {
			foreach ( array( 'after' => '00:00:00', 'before' => '23:59:59' ) as $key => $time ) { // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
				if ( ! empty( $date_query[0][ $key ] ) ) {
					$date                    = $date_query[0][ $key ];
					$date                    = ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ? $date . ' ' . $time : $date );
					$date_query[0][ $key ] = get_gmt_from_date( $date );
				}
			}
			return $date_query;
		}

		/**
		 * Get customer field value.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string  $field_id Field ID.
		 * @param WP_User $customer User.
		 * @param int     $number   Number of the customer in the export.
		 *
		 * @return mixed
		 */
		public function get_customer_field_value( $field_id, $customer, $number ) {
			switch ( $field_id ) {
				case 'customer-nr':
					return $number;
				case 'customer-id':
					return $customer->ID;
				case 'customer-email':
					return $customer->user_email;
				case 'customer-login':
					return $customer->user_login;
				case 'customer-nicename':
					return $customer->user_nicename;
				case 'customer-url':
					return $customer->user_url;
				case 'customer-registered':
					return $customer->user_registered;
				case 'customer-display-name':
					return $customer->display_name;
				case 'customer-first-name':
					return $customer->first_name;
				case 'customer-last-name':
					return $customer->last_name;
				case 'user-roles':
					return implode( alg_wc_export_get_option( 'alg_export_csv_separator_2_customers', ' / ' ), $customer->roles );
				case 'customer-debug':
					return '<pre>' . print_r( $customer, true ) . '</pre>'; // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
				case 'last-update':
					$last_update = (int) get_user_meta( $customer->ID, 'last_update', true );
					return ( $last_update > 0 ? wp_date( get_option( 'date_format' ), $last_update ) : '' );
				case 'total-spent':
					return $this->get_wc_customer( $customer->ID )->get_total_spent();
				case 'order-count':
					return $this->get_wc_customer( $customer->ID )->get_order_count();
				case 'last-order-date':
					$last_order = $this->get_wc_customer( $customer->ID )->get_last_order();
					return ( $last_order ? alg_wc_export_format_date( $last_order->get_date_created() ) : '' );
				case 'nickname':
				case 'first-name':
				case 'last-name':
				case 'description':
				case 'billing-first-name':
				case 'billing-last-name':
				case 'billing-company':
				case 'billing-address-1':
				case 'billing-address-2':
				case 'billing-city':
				case 'billing-postcode':
				case 'billing-country':
				case 'billing-state':
				case 'billing-phone':
				case 'billing-email':
				case 'shipping-first-name':
				case 'shipping-last-name':
				case 'shipping-company':
				case 'shipping-address-1':
				case 'shipping-address-2':
				case 'shipping-city':
				case 'shipping-postcode':
				case 'shipping-country':
				case 'shipping-state':
					return get_user_meta( $customer->ID, str_replace( '-', '_', $field_id ), true );
			}

			/**
			 * Filters the value of a field that was added with the filter `alg_wc_export_fields`.
			 *
			 * @since 3.0.0
			 *
			 * @param mixed   $value    Value.
			 * @param string  $field_id Field ID.
			 * @param WP_User $customer User.
			 */
			return apply_filters( 'alg_wc_export_customer_field_value', '', $field_id, $customer );
		}

		/**
		 * Get WooCommerce customer. A deleted user gives an empty customer.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param int $customer_id Customer ID.
		 *
		 * @return WC_Customer
		 */
		public function get_wc_customer( $customer_id ) {
			static $customer = null;
			static $id       = null;
			if ( $id !== $customer_id ) {
				$id = $customer_id;
				try {
					$customer = new WC_Customer( $customer_id );
				} catch ( Exception $e ) {
					$customer = new WC_Customer();
				}
			}
			return $customer;
		}

		/**
		 * Get a block of customers from orders.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array $columns Columns.
		 * @param int   $offset  Offset (in orders).
		 * @param int   $limit   Number of orders.
		 * @param array $state   Emails that are already in the export, and the totals of the customers.
		 *
		 * @return array
		 */
		public function get_customers_from_orders_rows( $columns, $offset, $limit, &$state ) {
			list( $order_ids, $total ) = alg_wc_export_get_orders( 'customers_from_orders', $offset, $limit );

			$state          = array_merge(
				array(
					'emails' => array(),
					'totals' => array(),
				),
				(array) $state
			);
			$do_totals      = $this->needs_all_blocks( 'customers_from_orders', $columns );
			$order_statuses = array_keys( wc_get_order_statuses() );
			$rows           = array();
			foreach ( $order_ids as $order_id ) {
				$order = wc_get_order( $order_id );
				if ( ! $order ) {
					continue; // An old order that is not in the order tables of WooCommerce.
				}

				if ( $do_totals && 0 !== (int) $order->get_customer_id() ) {
					$this->add_order_to_totals( $state['totals'], $order, $order_statuses );
				}

				$email = (string) $order->get_billing_email();
				if ( '' === $email || isset( $state['emails'][ $email ] ) ) {
					continue;
				}
				$state['emails'][ $email ] = 1;

				$number = count( $state['emails'] );
				$get    = function ( $field_id ) use ( $order, $number ) {
					return $this->get_customer_from_order_field_value( $field_id, $order, $number );
				};

				/** This filter is documented in includes/exporters/class-alg-wc-export-orders-exporter.php */
				$rows[] = apply_filters(
					'alg_wc_export_row',
					array_map( $get, wp_list_pluck( $columns, 'id' ) ),
					'customers_from_orders',
					$columns,
					array(
						'object' => $order,
						'item'   => null,
						'get'    => $get,
					)
				);
			}

			return array(
				'rows'  => $rows,
				'count' => count( $order_ids ),
				'total' => $total,
			);
		}

		/**
		 * Add an order to the totals of its customer.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array    $totals         Totals of all customers.
		 * @param WC_Order $order          Order.
		 * @param array    $order_statuses Order statuses.
		 */
		public function add_order_to_totals( &$totals, $order, $order_statuses ) {
			$customer_id = $order->get_customer_id();
			if ( ! isset( $totals[ $customer_id ] ) ) {
				$totals[ $customer_id ] = array(
					'total-spent' => 0,
					'order-count' => 0,
					'item-count'  => 0,
					'first-order' => '',
				);
			}
			if ( $order->is_paid() ) {
				$totals[ $customer_id ]['total-spent'] += $order->get_total();
			}
			if ( in_array( 'wc-' . $order->get_status(), $order_statuses, true ) ) {
				$totals[ $customer_id ]['order-count'] += 1;
				$totals[ $customer_id ]['item-count']  += $order->get_item_count();
				$totals[ $customer_id ]['first-order']  = alg_wc_export_format_date( $order->get_date_created() );
			}
		}

		/**
		 * Get customer from order field value.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string   $field_id Field ID.
		 * @param WC_Order $order    Last order of the customer.
		 * @param int      $number   Number of the customer in the export.
		 *
		 * @return mixed
		 */
		public function get_customer_from_order_field_value( $field_id, $order, $number ) {
			$customer_id = (int) $order->get_customer_id();

			if ( isset( $this->period_fields[ $field_id ] ) ) {
				// Filled in by `finish_row()`.
				return ( $customer_id ? '%alg-wc-export-replace-' . $this->period_fields[ $field_id ] . '=' . $customer_id . '%' : '' );
			}

			switch ( $field_id ) {
				case 'customer-nr':
					return $number;
				case 'customer-first-name':
					return ( $customer_id ? $this->get_wc_customer( $customer_id )->get_first_name() : '' );
				case 'customer-last-name':
					return ( $customer_id ? $this->get_wc_customer( $customer_id )->get_last_name() : '' );
				case 'customer-last-order-date':
					return alg_wc_export_format_date( $order->get_date_created() );
				case 'customer-id':
					return $customer_id;
				case 'user-roles':
					$user = ( $customer_id ? get_userdata( $customer_id ) : false );
					return ( $user ? implode( alg_wc_export_get_option( 'alg_export_csv_separator_2_customers', ' / ' ), $user->roles ) : 'guest' );
				case 'total-spent':
					return ( $customer_id ? $this->get_wc_customer( $customer_id )->get_total_spent() : '' );
				case 'order-count':
					return ( $customer_id ? $this->get_wc_customer( $customer_id )->get_order_count() : '' );
			}

			$order_field = str_replace( array( 'customer-', '-' ), array( '', '_' ), $field_id );
			if ( method_exists( $order, 'get_' . $order_field ) ) {
				return alg_wc_export_get_order_field( $order, $order_field );
			}

			/** This filter is documented in includes/exporters/class-alg-wc-export-orders-exporter.php */
			return apply_filters( 'alg_wc_export_order_field_value', '', $field_id, $order, null );
		}

		/**
		 * Fill in the totals of a customer.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array $row   Row.
		 * @param array $state Data of all blocks.
		 *
		 * @return array
		 */
		public function finish_row( $row, $state ) {
			if ( empty( $state['totals'] ) ) {
				return $row;
			}
			foreach ( $row as $i => $value ) {
				if (
					is_string( $value ) &&
					preg_match( '/^%alg-wc-export-replace-([a-z-]+)=(\d+)%$/', $value, $matches ) &&
					isset( $state['totals'][ $matches[2] ][ $matches[1] ] )
				) {
					$row[ $i ] = $state['totals'][ $matches[2] ][ $matches[1] ];
				}
			}
			return $row;
		}
	}

endif;

return new Alg_WC_Export_Customers_Exporter();

<?php
/**
 * Export WooCommerce - Exporter Orders Class
 *
 * @version 3.0.0
 * @since   1.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Export\Exporters
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Export_Orders_Exporter' ) ) :

	/**
	 * Alg_WC_Export_Orders_Exporter class.
	 *
	 * @version 3.0.0
	 * @since   1.0.0
	 */
	class Alg_WC_Export_Orders_Exporter {

		/**
		 * Get the columns of an export.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $tool_id Tool ID: `orders` or `orders_items`.
		 *
		 * @return array List of columns, each with `id` and `title`.
		 */
		public function get_export_columns( $tool_id ) {
			$helper  = alg_wc_export()->fields_helper;
			$columns = array();

			// Standard fields.
			$fields = (
				'orders_items' === $tool_id ?
				alg_wc_export_get_columns( $tool_id, $helper->get_order_items_export_fields(), $helper->get_order_items_export_default_fields_ids() ) :
				alg_wc_export_get_columns( $tool_id, $helper->get_order_export_fields(), $helper->get_order_export_default_fields_ids() )
			);
			foreach ( $fields as $field_id => $title ) {
				$columns[] = array(
					'id'    => $field_id,
					'title' => $title,
				);
			}

			// Additional fields.
			foreach ( alg_wc_export_get_meta_columns( $tool_id ) as $i => $column ) {
				$columns[] = array(
					'id'    => 'meta-' . $i,
					'title' => $column['title'],
					'meta'  => $column,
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
		 * Get a block of rows.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $tool_id Tool ID: `orders` or `orders_items`.
		 * @param array  $columns Columns, see `get_export_columns()`.
		 * @param int    $offset  Offset (in orders).
		 * @param int    $limit   Number of orders.
		 * @param array  $state   Data that is kept between the blocks.
		 *
		 * @return array `rows`, `count` (orders in this block, zero at the end) and `total` (all orders).
		 */
		public function get_export_rows( $tool_id, $columns, $offset, $limit, &$state ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
			list( $order_ids, $total ) = alg_wc_export_get_orders( $tool_id, $offset, $limit );

			$rows = array();
			foreach ( $order_ids as $order_id ) {
				$order = wc_get_order( $order_id );
				if ( ! $order ) {
					continue; // An old order that is not in the order tables of WooCommerce.
				}

				if ( 'orders_items' === $tool_id ) {
					foreach ( $order->get_items() as $item_id => $item ) {
						$rows[] = $this->get_row( $tool_id, $columns, $order, $item, $item_id );
					}
				} else {
					$rows[] = $this->get_row( $tool_id, $columns, $order );
				}

				/**
				 * Filters the rows that are added after the rows of an order.
				 *
				 * @since 3.0.0
				 *
				 * @param array                         $rows     Rows.
				 * @param string                        $tool_id  Tool ID.
				 * @param array                         $columns  Columns.
				 * @param WC_Order                      $order    Order.
				 * @param Alg_WC_Export_Orders_Exporter $exporter Exporter.
				 */
				$rows = array_merge( $rows, apply_filters( 'alg_wc_export_order_extra_rows', array(), $tool_id, $columns, $order, $this ) );
			}

			return array(
				'rows'  => $rows,
				'count' => count( $order_ids ),
				'total' => $total,
			);
		}

		/**
		 * Get one row.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string             $tool_id Tool ID.
		 * @param array              $columns Columns.
		 * @param WC_Order           $order   Order.
		 * @param WC_Order_Item|null $item    Order item.
		 * @param int|null           $item_id Order item ID.
		 *
		 * @return array
		 */
		public function get_row( $tool_id, $columns, $order, $item = null, $item_id = null ) {
			$row = array();
			foreach ( $columns as $column ) {
				$row[] = (
					isset( $column['meta'] ) ?
					$this->get_meta_value( $tool_id, $column['meta'], $order, $item ) :
					$this->get_field_value( $column['id'], $order, $item, $item_id )
				);
			}

			/**
			 * Filters a row of an export.
			 *
			 * @since 3.0.0
			 *
			 * @param array  $row     Row.
			 * @param string $tool_id Tool ID.
			 * @param array  $columns Columns.
			 * @param array  $context `object`, `item` and `get`, a function that returns the value of any field.
			 */
			return apply_filters(
				'alg_wc_export_row',
				$row,
				$tool_id,
				$columns,
				array(
					'object' => $order,
					'item'   => $item,
					'get'    => function ( $field_id ) use ( $order, $item, $item_id ) {
						return $this->get_field_value( $field_id, $order, $item, $item_id );
					},
				)
			);
		}

		/**
		 * Get the value of an additional (meta) field.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string             $tool_id Tool ID.
		 * @param array              $meta    Meta column.
		 * @param WC_Order           $order   Order.
		 * @param WC_Order_Item|null $item    Order item.
		 *
		 * @return mixed
		 */
		public function get_meta_value( $tool_id, $meta, $order, $item ) {
			if ( '' === $meta['value'] ) {
				return '';
			}
			if ( 'orders_items' === $tool_id && 'meta_product' === $meta['type'] && $item ) {
				$product_id = ( ! empty( $item['variation_id'] ) ) ? $item['variation_id'] : $item['product_id'];
				return get_post_meta( $product_id, $meta['value'], true );
			}
			return $order->get_meta( $meta['value'] );
		}

		/**
		 * Get the names of the products of an order.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param WC_Order $order         Order.
		 * @param bool     $with_quantity Whether to add the quantity.
		 *
		 * @return string
		 */
		public function get_order_items_text( $order, $with_quantity = false ) {
			$items = array();
			foreach ( $order->get_items() as $item_id => $item ) {
				$meta_info = ( ! empty( $item['variation_id'] ) ? alg_wc_export_get_order_item_meta_info( $item_id, $item, $order ) : '' );
				$items[]   = ( $with_quantity ? $item->get_quantity() . ' x ' : '' ) .
					alg_wc_export_clean_text( $item['name'] ) .
					( '' !== $meta_info ? ' [' . $meta_info . ']' : '' );
			}
			return implode( alg_wc_export_get_option( 'alg_export_csv_separator_2_orders', ' / ' ), $items );
		}

		/**
		 * Get field value.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string             $field_id Field ID.
		 * @param WC_Order           $order    Order.
		 * @param WC_Order_Item|null $item     Order item.
		 * @param int|null           $item_id  Order item ID.
		 *
		 * @return mixed
		 *
		 * @todo (dev) `backend-order-notes`: Export latest note only.
		 * @todo (dev) `backend-order-notes`: Export a) private notes only, b) customer notes only.
		 */
		public function get_field_value( $field_id, $order, $item = null, $item_id = null ) {
			$sep2 = alg_wc_export_get_option( 'alg_export_csv_separator_2_orders', ' / ' );

			if ( 0 === strpos( $field_id, 'item-' ) && ! $item ) {
				return '';
			}

			switch ( $field_id ) {
				case 'item-id':
					return $item_id;

				case 'item-debug':
					return '<pre>' . print_r( $item, true ) . '</pre>'; // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r

				case 'item-name':
					return alg_wc_export_clean_text( $item['name'] );

				case 'item-sku':
					if ( isset( $item['variation_id'] ) && $item['variation_id'] > 0 ) {
						return get_post_meta( $item['variation_id'], '_sku', true );
					}
					if ( isset( $item['product_id'] ) && $item['product_id'] > 0 ) {
						return get_post_meta( $item['product_id'], '_sku', true );
					}
					return '';

				case 'item-product-input-fields':
					return alg_wc_export_get_order_item_product_input_fields( $item_id, $item, $order );

				case 'item-meta':
					return alg_wc_export_get_order_item_meta_info( $item_id, $item, $order );

				case 'item-variation-meta':
					return ( ! empty( $item['variation_id'] ) ) ? alg_wc_export_get_order_item_meta_info( $item_id, $item, $order ) : '';

				case 'item-qty':
					return $item['qty'];

				case 'item-tax-class':
					return $item['tax_class'];

				case 'item-product-id':
					return $item['product_id'];

				case 'item-variation-id':
					return $item['variation_id'];

				case 'item-line-subtotal':
					return $item['line_subtotal'];

				case 'item-line-total':
					return $item['line_total'];

				case 'item-line-subtotal-tax':
					return $item['line_subtotal_tax'];

				case 'item-line-tax':
					return $item['line_tax'];

				case 'item-line-total-plus-tax':
					return (float) $item['line_total'] + (float) $item['line_tax'];

				case 'item-line-subtotal-plus-tax':
					return (float) $item['line_subtotal'] + (float) $item['line_subtotal_tax'];

				case 'order-id':
					return $order->get_id();

				case 'order-number':
					return $order->get_order_number();

				case 'order-status':
					return $order->get_status();

				case 'order-date':
					$date = alg_wc_export_format_date( $order->get_date_created() );
					return ( alg_wc_export_get_flag( 'alg_export_csv_standard' ) ? $date : str_replace( ',', ' ', $date ) );

				case 'order-time':
					return alg_wc_export_format_date( $order->get_date_created(), get_option( 'time_format' ) );

				case 'order-date-paid':
					return alg_wc_export_format_date( $order->get_date_paid() );

				case 'order-date-completed':
					return alg_wc_export_format_date( $order->get_date_completed() );

				case 'order-item-count':
					return $order->get_item_count();

				case 'order-items':
					return $this->get_order_items_text( $order );

				case 'order-items-qty':
					return $this->get_order_items_text( $order, true );

				case 'order-product-input-fields':
					$result = array();
					foreach ( $order->get_items() as $_item_id => $_item ) {
						$result[] = alg_wc_export_get_order_item_product_input_fields( $_item_id, $_item, $order );
					}
					return implode( $sep2, $result );

				case 'order-currency':
					return $order->get_currency();

				case 'order-total':
					return $order->get_total();

				case 'order-total-tax':
					return $order->get_total_tax();

				case 'order-tax-by-rate':
					$result = array();
					foreach ( $order->get_items( 'tax' ) as $tax ) {
						$result[] = sprintf(
							'%s (%s%%): %s',
							$tax->get_label(),
							(float) $tax->get_rate_percent(),
							wc_format_decimal( (float) $tax->get_tax_total() + (float) $tax->get_shipping_tax_total(), wc_get_price_decimals() )
						);
					}
					return implode( $sep2, $result );

				case 'order-shipping-total':
					return $order->get_shipping_total();

				case 'order-shipping-tax':
					return $order->get_shipping_tax();

				case 'order-discount-total':
					return $order->get_discount_total();

				case 'order-coupons':
					return implode( $sep2, $order->get_coupon_codes() );

				case 'order-fees-total':
					return wc_format_decimal( $order->get_total_fees(), wc_get_price_decimals() );

				case 'order-refunded-total':
					return wc_format_decimal( $order->get_total_refunded(), wc_get_price_decimals() );

				case 'order-total-after-refunds':
					return wc_format_decimal( (float) $order->get_total() - (float) $order->get_total_refunded(), wc_get_price_decimals() );

				case 'order-transaction-id':
					return $order->get_transaction_id();

				case 'order-payment-method':
					return $order->get_payment_method_title();

				case 'order-notes':
					return $order->get_customer_note();

				case 'customer-id':
					return (int) $order->get_user_id();

				case 'shipping-method':
					$result = array();
					foreach ( $order->get_items( 'shipping' ) as $shipping_item ) {
						$result[] = $shipping_item->get_method_title();
					}
					return implode( $sep2, $result );

				case 'backend-order-notes':
					$notes = array();
					remove_filter( 'comments_clauses', array( 'WC_Comments', 'exclude_order_comments' ) );
					$comments = get_comments(
						array(
							'post_id' => $order->get_id(),
							'approve' => 'approve',
							'type'    => '',
						)
					);
					foreach ( $comments as $comment ) {
						$notes[] = $comment->comment_content;
					}
					add_filter( 'comments_clauses', array( 'WC_Comments', 'exclude_order_comments' ) );
					return implode( $sep2, $notes );

				case 'billing-first-name':
				case 'billing-last-name':
				case 'billing-company':
				case 'billing-address-1':
				case 'billing-address-2':
				case 'billing-city':
				case 'billing-state':
				case 'billing-postcode':
				case 'billing-country':
				case 'billing-phone':
				case 'billing-email':
				case 'shipping-first-name':
				case 'shipping-last-name':
				case 'shipping-company':
				case 'shipping-address-1':
				case 'shipping-address-2':
				case 'shipping-city':
				case 'shipping-state':
				case 'shipping-postcode':
				case 'shipping-country':
					return alg_wc_export_get_order_field( $order, str_replace( '-', '_', $field_id ) );
			}

			/**
			 * Filters the value of a field that was added with the filter `alg_wc_export_fields`.
			 *
			 * @since 3.0.0
			 *
			 * @param mixed              $value    Value.
			 * @param string             $field_id Field ID.
			 * @param WC_Order           $order    Order.
			 * @param WC_Order_Item|null $item     Order item.
			 */
			return apply_filters( 'alg_wc_export_order_field_value', '', $field_id, $order, $item );
		}
	}

endif;

return new Alg_WC_Export_Orders_Exporter();

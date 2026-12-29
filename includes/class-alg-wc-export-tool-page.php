<?php
/**
 * Export WooCommerce - Tool Page Class
 *
 * One page for each export: the columns, the rows, the preview and the download.
 *
 * @version 3.0.0
 * @since   3.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Export
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Export_Tool_Page' ) ) :

	/**
	 * Alg_WC_Export_Tool_Page class.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	class Alg_WC_Export_Tool_Page {

		/**
		 * Number of rows in the preview.
		 *
		 * @since 3.0.0
		 */
		const PREVIEW_ROWS = 50;

		/**
		 * Admin pages.
		 *
		 * @since 3.0.0
		 *
		 * @var Alg_WC_Export_Admin_Pages
		 */
		private $pages;

		/**
		 * Constructor.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param Alg_WC_Export_Admin_Pages $pages Admin pages.
		 */
		public function __construct( $pages ) {
			$this->pages = $pages;
			add_action( 'wp_loaded', array( $this, 'skip_woocommerce_save' ), 0 );
			add_action( 'admin_init', array( $this, 'handle_form' ) );
			add_action( 'admin_head', array( $this, 'remove_help' ) );
			add_filter( 'woocommerce_display_admin_footer_text', array( $this, 'hide_footer_text' ) );
		}

		/**
		 * Remove the help of WooCommerce: it is not about this page, and it covers the links in the header.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function remove_help() {
			if ( $this->pages->is_settings_page() ) {
				get_current_screen()->remove_help_tabs();
			}
		}

		/**
		 * Remove the request to rate WooCommerce on this page.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param bool $is_visible Whether the text is visible.
		 *
		 * @return bool
		 */
		public function hide_footer_text( $is_visible ) {
			return ( $this->pages->is_settings_page() ? false : $is_visible );
		}

		/**
		 * The form of an export has its own nonce and is saved in `handle_form()`, not by WooCommerce.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function skip_woocommerce_save() {
			if ( isset( $_POST['alg_wc_export_tool_nonce'] ) && $this->pages->is_tools_page() ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
				add_filter( 'woocommerce_save_settings_alg_wc_export_' . $this->pages->get_current_tool(), '__return_false', PHP_INT_MAX );
			}
		}

		/**
		 * Does the export have its own settings?
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $tool_id Tool ID.
		 *
		 * @return bool
		 */
		public function has_settings( $tool_id ) {
			return ( '' !== $tool_id && $this->pages->get_tool_section( $tool_id ) === $tool_id );
		}

		/**
		 * Get the settings tab, ready for this export.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $tool_id Tool ID.
		 *
		 * @return Alg_WC_Settings_Export|null
		 */
		private function get_settings_tab( $tool_id ) {
			global $current_section, $current_tab;
			$current_section = $tool_id; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			$current_tab     = 'alg_wc_export'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			if ( ! class_exists( 'WC_Admin_Settings', false ) ) {
				include_once WC()->plugin_path() . '/includes/admin/class-wc-admin-settings.php';
			}
			foreach ( WC_Admin_Settings::get_settings_pages() as $page ) {
				if ( $page instanceof Alg_WC_Settings_Export ) {
					return $page;
				}
			}
			return null;
		}

		/**
		 * Save the choices, then show the page with the same dates.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function handle_form() {
			if ( ! $this->pages->is_tools_page() || ! isset( $_POST['alg_wc_export_tool_nonce'] ) ) {
				return;
			}
			$tool_id = $this->pages->get_current_tool();
			check_admin_referer( 'alg_wc_export_tool_' . $tool_id, 'alg_wc_export_tool_nonce' );
			if ( ! current_user_can( 'manage_woocommerce' ) || ! alg_wc_export_current_user_can_export() ) { // phpcs:ignore WordPress.WP.Capabilities.Unknown
				wp_die( esc_html( alg_wc_export_get_no_access_text() ), '', array( 'response' => 403 ) );
			}

			$values = array();
			foreach ( array( 'range', 'start_date', 'end_date', 'alg_export_filter_all_columns', 'guide', 'step', 'get', 'alg_wc_export_changed' ) as $key ) {
				$values[ $key ] = ( isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '' );
			}
			if ( 'custom' !== $values['range'] ) {
				$values['start_date'] = '';
				$values['end_date']   = '';
			} elseif ( '' === $values['start_date'] . $values['end_date'] ) {
				$values['range'] = 'all_time';
			}

			$args = array();
			if ( '0' !== $values['alg_wc_export_changed'] && $this->has_settings( $tool_id ) ) {
				$tab = $this->get_settings_tab( $tool_id );
				if ( $tab ) {
					$tab->save();
					$args['saved'] = ( isset( $_POST[ 'alg_wc_export_' . $tool_id . '_reset' ] ) ? 'reset' : '1' );

					/**
					 * Fires after the choices of an export are saved.
					 *
					 * @since 3.0.0
					 *
					 * @param string $tool_id Tool ID.
					 */
					do_action( 'alg_wc_export_tool_saved', $tool_id );
				}
			}

			unset( $values['alg_wc_export_changed'] );
			$args = array_map( 'rawurlencode', array_filter( array_merge( $values, $args ), 'strlen' ) );
			wp_safe_redirect( add_query_arg( $args, $this->pages->get_tool_url( $tool_id ) ) . '#alg-wc-export-result' );
			exit;
		}

		/**
		 * Get the settings of an export in groups.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $tool_id Tool ID.
		 *
		 * @return array `columns`, `rows` and `more`: lists of fields.
		 */
		private function get_groups( $tool_id ) {
			$groups = array(
				'columns' => array(),
				'rows'    => array(),
				'more'    => array(),
			);
			$tab    = ( $this->has_settings( $tool_id ) ? $this->get_settings_tab( $tool_id ) : null );
			if ( ! $tab ) {
				return $groups;
			}
			$steps = array(
				'alg_export_' . $tool_id . '_fields'     => 'columns',
				'alg_export_products_attribute'          => 'columns',
				'alg_export_' . $tool_id . '_statuses'   => 'rows',
				'alg_export_customers_user_roles'        => 'rows',
				'alg_export_products_variation_newline'  => 'rows',
			);
			$card  = array();
			$count = 0;
			foreach ( $tab->get_settings() as $field ) {
				$id = ( $field['id'] ?? '' );
				if ( isset( $steps[ $id ] ) ) {
					$groups[ $steps[ $id ] ][] = $field;
					continue;
				}
				if ( 'title' === $field['type'] ) {
					if ( isset( $field['desc'] ) && alg_wc_export_get_tool_description( $tool_id ) === $field['desc'] ) {
						$field['title'] = __( 'Columns from Meta Fields', 'export-woocommerce' );
						unset( $field['desc'] );
					} elseif ( false !== strpos( $id, '_filter_options' ) ) {
						$field['title'] = __( 'When You Open This Page', 'export-woocommerce' );
						$field['desc']  = (
							'products' === $tool_id ?
							__( 'The dates and the file type that are chosen at the start. The dates are also used by links and programs that load this file without dates.', 'export-woocommerce' ) :
							__( 'The dates and the file type that are chosen at the start. Links and programs that load this file without dates get all dates.', 'export-woocommerce' )
						);
					}
					$card  = array( array( 'type' => 'alg_wc_export_card_start' ), $field );
					$count = 0;
					continue;
				}
				$card[] = $field;
				if ( 'sectionend' !== $field['type'] ) {
					$count += ( in_array( $field['type'], array( 'alg_wc_export_titles', 'alg_wc_export_sorted' ), true ) ? 0 : 1 );
				} elseif ( $count > 0 ) {
					$groups['more'] = array_merge( $groups['more'], $card, array( array( 'type' => 'alg_wc_export_card_end' ) ) );
				}
			}
			return $groups;
		}

		/**
		 * Output fields in a table.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array $fields Fields.
		 */
		private function output_fields( $fields ) {
			if ( ! empty( $fields ) ) {
				echo '<table class="form-table">';
				WC_Admin_Settings::output_fields( $fields );
				echo '</table>';
			}
		}

		/**
		 * The dates and the text filter.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $tool_id Tool ID.
		 * @param string $range   Chosen range.
		 */
		private function output_dates( $tool_id, $range ) {
			$ranges = array( 'all_time' => array( 'title' => __( 'All time', 'export-woocommerce' ) ) );
			if ( array_filter( alg_wc_export_get_saved_date_range( $tool_id ) ) ) {
				$ranges = array( 'saved' => array( 'title' => __( 'Your default dates', 'export-woocommerce' ) ) ) + $ranges;
			}
			$ranges += alg_wc_export_get_ranges() + array( 'custom' => array( 'title' => __( 'Custom dates', 'export-woocommerce' ) ) );
			?>
			<div class="alg-wc-export-fields-row">
				<label>
					<?php esc_html_e( 'Dates', 'export-woocommerce' ); ?>
					<select name="range" class="alg-wc-export-range">
						<?php foreach ( $ranges as $id => $data ) : ?>
							<option value="<?php echo esc_attr( $id ); ?>"<?php selected( $range, $id ); ?>><?php echo esc_html( $data['title'] ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label class="alg-wc-export-custom-date"<?php echo ( 'custom' !== $range ? ' hidden' : '' ); ?>><?php esc_html_e( 'From', 'export-woocommerce' ); ?> <input type="text" class="alg-wc-export-date" name="start_date" id="start_date" autocomplete="off" placeholder="YYYY-MM-DD" value="<?php echo esc_attr( $this->pages->get_query_value( 'start_date' ) ); ?>"></label>
				<label class="alg-wc-export-custom-date"<?php echo ( 'custom' !== $range ? ' hidden' : '' ); ?>><?php esc_html_e( 'To', 'export-woocommerce' ); ?> <input type="text" class="alg-wc-export-date" name="end_date" id="end_date" autocomplete="off" placeholder="YYYY-MM-DD" value="<?php echo esc_attr( $this->pages->get_query_value( 'end_date' ) ); ?>"></label>
				<label><?php esc_html_e( 'Only rows with this text', 'export-woocommerce' ); ?> <input type="text" name="alg_export_filter_all_columns" value="<?php echo esc_attr( alg_wc_export()->core->get_text_filter() ); ?>"></label>
			</div>
			<?php
		}

		/**
		 * Get the chosen range.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $tool_id Tool ID.
		 *
		 * @return string
		 */
		private function get_range( $tool_id ) {
			$range = $this->pages->get_query_value( 'range' );
			if ( isset( alg_wc_export_get_ranges()[ $range ] ) ) {
				return $range;
			}
			if ( '' !== $this->pages->get_query_value( 'start_date' ) . $this->pages->get_query_value( 'end_date' ) ) {
				return 'custom';
			}
			$saved = array_filter( alg_wc_export_get_saved_date_range( $tool_id ) );
			return ( ! empty( $saved ) && 'all_time' !== $range ? 'saved' : 'all_time' );
		}

		/**
		 * The page of an export.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $tool_id Tool ID.
		 */
		public function output( $tool_id ) {
			alg_wc_export_set_time_limit();

			$tool   = alg_wc_export_get_export_tools_data()[ $tool_id ];
			$groups = $this->get_groups( $tool_id );
			$has    = ! empty( $groups['columns'] );

			/** This action is documented in includes/settings/class-alg-wc-settings-export.php */
			do_action( 'alg_wc_export_before_settings', $tool_id );

			$range = $this->get_range( $tool_id );
			if ( 'saved' === $range ) {
				$_GET['range'] = $range; // The preview and the text about the dates use it too.
			}
			$args = array_filter(
				array(
					'start_date'                    => ( 'custom' === $range ? $this->pages->get_query_value( 'start_date' ) : '' ),
					'end_date'                      => ( 'custom' === $range ? $this->pages->get_query_value( 'end_date' ) : '' ),
					'range'                         => ( 'custom' === $range ? '' : $range ),
					'alg_export_filter_all_columns' => alg_wc_export()->core->get_text_filter(),
				),
				'strlen'
			);
			$data     = Alg_WC_Export_Job::preview( $tool_id, self::PREVIEW_ROWS, alg_wc_export()->core->get_request_args( $tool_id ) );
			$is_guide = ( $has && '1' === $this->pages->get_query_value( 'guide' ) );
			$step     = ( $is_guide ? min( 3, max( 1, (int) $this->pages->get_query_value( 'step' ) ) ) : 1 );
			$titles   = array(
				1 => __( 'Choose the columns', 'export-woocommerce' ),
				2 => __( 'Choose the rows', 'export-woocommerce' ),
				3 => __( 'Check and download', 'export-woocommerce' ),
			);
			if ( ! $has ) {
				unset( $titles[1] );
			}
			?>
			<div class="alg-wc-export-title">
				<div>
					<h1><?php echo esc_html( $tool['title'] ); ?></h1>
					<p class="alg-wc-export-desc"><?php echo esc_html( $tool['desc'] ); ?></p>
				</div>
				<?php if ( $has ) : ?>
					<button type="button" class="button alg-wc-export-guide-switch" aria-pressed="<?php echo ( $is_guide ? 'true' : 'false' ); ?>" data-on="<?php esc_attr_e( 'Close Wizard', 'export-woocommerce' ); ?>" data-off="<?php esc_attr_e( 'Open Wizard', 'export-woocommerce' ); ?>"><?php echo esc_html( $is_guide ? __( 'Close Wizard', 'export-woocommerce' ) : __( 'Open Wizard', 'export-woocommerce' ) ); ?></button>
				<?php endif; ?>
			</div>
			<?php $this->output_saved_notice(); ?>
			<form class="alg-wc-export-tool<?php echo ( $is_guide ? ' is-guide' : '' ); ?>" data-step="<?php echo esc_attr( $step ); ?>" action="<?php echo esc_url( $this->pages->get_tool_url( $tool_id ) ); ?>" method="post">
				<?php wp_nonce_field( 'alg_wc_export_tool_' . $tool_id, 'alg_wc_export_tool_nonce' ); ?>
				<input type="hidden" name="alg_wc_export_changed" value="1">
				<input type="hidden" name="guide" value="<?php echo ( $is_guide ? '1' : '' ); ?>">
				<input type="hidden" name="step" value="">
				<input type="hidden" name="get" value="">
				<?php if ( $has ) : ?>
					<ol class="alg-wc-export-progress">
						<?php foreach ( $titles as $number => $title ) : ?>
							<li><button type="button" data-go="<?php echo esc_attr( $number ); ?>"><?php echo esc_html( $number . '. ' . $title ); ?></button></li>
						<?php endforeach; ?>
					</ol>
					<section class="alg-wc-export-card alg-wc-export-step" data-step="1">
						<?php $this->output_step_title( 1, $titles ); ?>
						<?php $this->output_fields( $groups['columns'] ); ?>
					</section>
				<?php endif; ?>
				<section class="alg-wc-export-card alg-wc-export-step" data-step="2">
					<?php $this->output_step_title( 2, $titles ); ?>
					<?php $this->output_dates( $tool_id, $range ); ?>
					<?php $this->output_fields( $groups['rows'] ); ?>
					<?php if ( ! $has ) : ?>
						<p class="alg-wc-export-note"><a href="<?php echo esc_url( $this->pages->get_section_url( $this->pages->get_tool_section( $tool_id ) ) ); ?>"><?php esc_html_e( 'More settings of this export', 'export-woocommerce' ); ?></a></p>
					<?php endif; ?>
				</section>
				<section class="alg-wc-export-card alg-wc-export-step" data-step="3" id="alg-wc-export-result">
					<?php $this->output_step_title( 3, $titles ); ?>
					<div class="alg-wc-export-bar">
						<p>
							<?php echo esc_html( $this->pages->get_rows_text( $tool_id, $data, alg_wc_export_get_date_range( $tool_id ) ) ); ?>
							<?php $this->pages->output_status_text( $tool_id ); ?>
						</p>
						<div class="alg-wc-export-buttons">
							<?php $this->pages->output_download_buttons( $tool_id, $args ); ?>
						</div>
					</div>
					<p class="alg-wc-export-status" role="status" hidden></p>
					<div class="alg-wc-export-table" tabindex="0" role="region" aria-label="<?php esc_attr_e( 'Preview', 'export-woocommerce' ); ?>">
						<?php
						echo wp_kses_post(
							alg_wc_export_get_table_html(
								array_merge( array( $data['titles'] ), $data['rows'] ),
								array(
									'table_class' => 'widefat striped',
									'escape'      => true,
								)
							)
						);
						?>
					</div>
				</section>
				<?php if ( ! empty( $groups['more'] ) ) : ?>
					<details class="alg-wc-export-more">
						<summary><?php esc_html_e( 'More options', 'export-woocommerce' ); ?> <span><?php echo esc_html( $this->get_more_text( $groups['more'] ) ); ?></span></summary>
						<?php WC_Admin_Settings::output_fields( $groups['more'] ); ?>
					</details>
				<?php endif; ?>
				<div class="alg-wc-export-foot">
					<button type="button" class="button alg-wc-export-back"><?php esc_html_e( 'Back', 'export-woocommerce' ); ?></button>
					<button type="button" class="button button-primary alg-wc-export-next"><?php esc_html_e( 'Next', 'export-woocommerce' ); ?></button>
					<button type="submit" class="button button-primary alg-wc-export-update"><?php echo esc_html( $has ? __( 'Save and Update Preview', 'export-woocommerce' ) : __( 'Update Preview', 'export-woocommerce' ) ); ?></button>
				</div>
			</form>
			<?php
		}

		/**
		 * Get the text about what is under "More options".
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array $fields Fields.
		 *
		 * @return string
		 */
		private function get_more_text( $fields ) {
			$titles = array();
			foreach ( $fields as $field ) {
				if ( 'title' === $field['type'] && ! empty( $field['title'] ) ) {
					$titles[] = $field['title'];
				}
			}
			return implode( ', ', $titles );
		}

		/**
		 * Title of a step.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param int   $step   Step.
		 * @param array $titles Titles of all steps.
		 */
		private function output_step_title( $step, $titles ) {
			$number = array_search( $step, array_keys( $titles ), true ) + 1;
			echo '<h2 tabindex="-1">' . esc_html( $number . '. ' . $titles[ $step ] ) . '</h2>';
		}

		/**
		 * Say that the choices are saved.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		private function output_saved_notice() {
			$saved = $this->pages->get_query_value( 'saved' );
			if ( '' !== $saved ) {
				echo '<div class="notice notice-success inline"><p>' .
					esc_html(
						'reset' === $saved ?
						__( 'The settings of this export have been reset.', 'export-woocommerce' ) :
						__( 'Saved. The preview and the file use your choices, also next time.', 'export-woocommerce' )
					) .
				'</p></div>';
			}
		}
	}

endif;

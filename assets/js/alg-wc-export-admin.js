/**
 * Export WooCommerce - Admin JS
 *
 * @version 3.0.0
 * @since   3.0.0
 *
 * @author WPFactory
 */

jQuery( function ( $ ) {
	var data = window.alg_wc_export_admin;

	/* Date fields. */
	$( '.alg-wc-export-date' ).each( function () {
		var options = { dateFormat: 'yy-mm-dd', changeYear: true, changeMonth: true };
		if ( data.has_time && $.fn.datetimepicker ) {
			$( this ).datetimepicker( options );
		} else {
			$( this ).datepicker( options );
		}
	} );

	/* On a phone the open tab must be in view. */
	$( '.alg-wc-export-header__tabs' ).each( function () {
		var current = this.querySelector( '.current' );
		if ( current && this.scrollWidth > this.clientWidth ) {
			var a = this.getBoundingClientRect(), b = current.getBoundingClientRect();
			this.scrollLeft += b.left + b.width / 2 - a.left - a.width / 2;
		}
	} );

	/* The list of fields: choose, order and rename. */
	$( '.alg-wc-export-picker' ).each( function () {
		var $picker = $( this );
		var $list = $picker.find( 'ul' );

		function update() {
			$picker.find( '.alg-wc-export-picker__count' ).text( $list.find( 'input[type="checkbox"]:checked' ).length );
			$( '#alg_export_products_attribute' ).closest( 'tr' ).toggle( $list.find( 'input[value="product-attributes"]' ).prop( 'checked' ) === true );
		}

		function changed() {
			update();
			$list.find( 'input[type="checkbox"]' ).first().trigger( 'change' ); // WooCommerce warns about unsaved changes.
		}

		$list.sortable( { handle: '.alg-wc-export-picker__handle', axis: 'y', update: changed } );

		$list.on( 'change', 'input[type="checkbox"]', update );

		$picker.on( 'click', '[data-check]', function () {
			$list.find( 'input[type="checkbox"]' ).prop( 'checked', 'all' === $( this ).data( 'check' ) );
			changed();
		} );

		$list.on( 'click', '[data-move]', function () {
			var $item = $( this ).closest( 'li' );
			if ( 'up' === $( this ).data( 'move' ) ) {
				$item.prev().before( $item );
			} else {
				$item.next().after( $item );
			}
			$( this ).trigger( 'focus' );
			changed();
		} );

		update();
	} );

	/* The custom dates are needed only for "Custom Date Range". */
	$( 'select[id$="_fields_date_filter"]' ).on( 'change', function () {
		$( this ).closest( 'table' ).find( '.alg-wc-export-date' ).closest( 'tr' ).toggle( 'custom_date_range' === this.value );
	} ).trigger( 'change' );

	/* WooCommerce warns about unsaved settings after any change. The forms of these pages have their own warning. */
	$( document ).on( 'change input', '.alg-wc-export.is-tools', function () {
		window.setTimeout( function () {
			window.onbeforeunload = null;
		}, 0 );
	} );

	/* The page of an export: columns, rows, preview and download in one form. */
	$( '.alg-wc-export-tool' ).each( function () {
		var $form = $( this );
		var $status = $form.find( '.alg-wc-export-status' );
		var $guide = $form.find( '[name="guide"]' );
		var $switch = $( '.alg-wc-export-guide-switch' );
		var hasChanges = false; // The preview is old.
		var hasUnsaved = false; // The choices are not saved.
		var isReady = false;
		var step = parseInt( $form.data( 'step' ), 10 );
		var query = window.URLSearchParams ? new URLSearchParams( window.location.search ) : null;

		function isGuide() {
			return '1' === $guide.val();
		}

		function submit( values ) {
			$.each( values, function ( name, value ) {
				$form.find( '[name="' + name + '"]' ).val( value );
			} );
			$form.find( '.alg-wc-export-update' ).trigger( 'click' );
		}

		function showStep( next, hasFocus ) {
			step = next;
			$form.toggleClass( 'is-guide', isGuide() );
			$form.find( '.alg-wc-export-step' ).each( function () {
				this.hidden = isGuide() && $( this ).data( 'step' ) !== step;
			} );
			$form.find( '.alg-wc-export-progress button' ).each( function () {
				var isCurrent = $( this ).data( 'go' ) === step;
				$( this ).toggleClass( 'current', isCurrent );
				if ( isCurrent ) {
					$( this ).attr( 'aria-current', 'step' );
				} else {
					$( this ).removeAttr( 'aria-current' );
				}
			} );
			$form.find( '.alg-wc-export-back' ).prop( 'hidden', ! isGuide() || 1 === step );
			$form.find( '.alg-wc-export-next' ).prop( 'hidden', ! isGuide() || 3 === step );
			$form.find( '.alg-wc-export-update' ).prop( 'hidden', isGuide() || ! hasChanges );
			$form.find( '.alg-wc-export-foot' ).prop( 'hidden', ! isGuide() && ! hasChanges );
			$form.find( '.select2-container' ).css( 'width', '' );
			if ( hasFocus ) {
				$form.find( '.alg-wc-export-step[data-step="' + step + '"] > h2' ).trigger( 'focus' );
				window.scrollTo( 0, 0 );
			}
		}

		/* The last step shows the data with the new choices. */
		function go( next ) {
			if ( 3 === next && hasChanges ) {
				submit( { step: 3 } );
			} else {
				showStep( next, true );
			}
		}

		function change( isUnsaved ) {
			hasChanges = true;
			hasUnsaved = hasUnsaved || isUnsaved;
			$form.find( '[name="alg_wc_export_changed"]' ).val( hasUnsaved ? 1 : 0 );
			$status.text( data.text.unsaved ).prop( 'hidden', false );
			showStep( step );
		}

		$form.find( '[name="alg_wc_export_changed"]' ).val( 0 );
		$form.on( 'change input sortupdate', function ( event ) {
			if ( isReady ) {
				change( ! $( event.target ).closest( '.alg-wc-export-fields-row' ).length );
			}
		} );
		$form.on( 'click', '.alg-wc-export-calculated [data-remove]', function () {
			change( true );
		} );
		$form.on( 'change', '.alg-wc-export-range', function () {
			$form.find( '.alg-wc-export-custom-date' ).prop( 'hidden', 'custom' !== this.value );
		} );

		$form.on( 'click', '[data-go]', function () {
			go( $( this ).data( 'go' ) );
		} );
		$form.on( 'click', '.alg-wc-export-back', function () {
			go( step - 1 );
		} );
		$form.on( 'click', '.alg-wc-export-next', function () {
			go( step + 1 );
		} );
		$switch.on( 'click', function () {
			$guide.val( isGuide() ? '' : '1' );
			$switch.text( $switch.data( isGuide() ? 'on' : 'off' ) ).attr( 'aria-pressed', isGuide() ? 'true' : 'false' );
			showStep( 1 );
		} );

		/* Enter in a field shows the data. */
		$form.on( 'submit', function () {
			var $step = $form.find( '[name="step"]' );
			hasUnsaved = false;
			if ( isGuide() && ! $step.val() ) {
				$step.val( step );
			}
		} );

		/* A download with new choices: save, then start it. */
		$form.on( 'click', '.alg-wc-export-download', function ( event ) {
			if ( hasChanges ) {
				event.preventDefault();
				event.stopImmediatePropagation();
				submit( { step: 3, get: $( this ).data( 'format' ) } );
			}
		} );

		$( window ).on( 'beforeunload', function ( event ) {
			if ( hasUnsaved ) {
				event.preventDefault();
				return data.text.unsaved;
			}
		} );

		$( window ).on( 'load', function () {
			var format = query ? query.get( 'get' ) : '';

			// The fields of WooCommerce are ready now: later changes are made by the user.
			window.setTimeout( function () {
				isReady = true;
				if ( $( '.alg-wc-export-ai-filled' ).length ) {
					change( true );
				}
				if ( format && /^[a-z]+$/.test( format ) ) {
					$form.find( '.alg-wc-export-download[data-format="' + format + '"]' ).each( function () {
						this.click();
					} );
				}
			}, 0 );
			if ( query && window.history.replaceState ) {
				query.delete( 'get' );
				query.delete( 'saved' );
				window.history.replaceState( null, '', window.location.pathname + '?' + query.toString() );
			}
		} );

		showStep( step );
	} );

	function post( action, values ) {
		return $.post( data.ajax_url, $.extend( { action: action, nonce: data.nonce }, values ) );
	}

	function getError( response ) {
		response = response && response.responseJSON ? response.responseJSON : response;
		return response && response.data && response.data.message ? response.data.message : data.text.error;
	}

	/* Download in steps. Without it the link gives the file at once. */
	function download( $button, values ) {
		var $status = $button.closest( '.alg-wc-export-card' ).find( '.alg-wc-export-status' ).first().prop( 'hidden', false );
		var $buttons = $( '.alg-wc-export-download' ).addClass( 'disabled' );

		function show( text ) {
			$status.text( text );
		}

		function stop( response ) {
			show( getError( response ) );
			$buttons.removeClass( 'disabled' );
		}

		function step( id ) {
			post( 'alg_wc_export_job_step', { id: id } ).done( function ( response ) {
				if ( ! response.success ) {
					stop( response );
				} else if ( response.data.url ) {
					show( data.text.done );
					$buttons.removeClass( 'disabled' );
					window.location.href = response.data.url;
				} else {
					show( data.text.progress.replace( '%s', response.data.progress ) );
					step( id );
				}
			} ).fail( stop );
		}

		show( data.text.progress.replace( '%s', 0 ) );
		post( 'alg_wc_export_job_start', values ).done( function ( response ) {
			if ( response.success ) {
				step( response.data.id );
			} else {
				stop( response );
			}
		} ).fail( stop );
	}

	$( document ).on( 'click', '.alg-wc-export-download', function ( event ) {
		var values;
		if ( $( this ).hasClass( 'disabled' ) ) {
			event.preventDefault();
			return;
		}
		if ( ! data.steps || ! window.URLSearchParams ) {
			return;
		}
		event.preventDefault();
		values = { tool: $( this ).data( 'tool' ), format: $( this ).data( 'format' ) };
		new URLSearchParams( this.search ).forEach( function ( value, key ) {
			if ( ! values[ key ] && 0 !== key.indexOf( 'alg_export_xml' ) && 'alg_export' !== key ) {
				values[ key ] = value;
			}
		} );
		download( $( this ), values );
	} );

	$( document ).on( 'submit', '.alg-wc-export-ai', function () {
		$( this ).find( 'button[type="submit"]' ).prop( 'disabled', true );
	} );
} );

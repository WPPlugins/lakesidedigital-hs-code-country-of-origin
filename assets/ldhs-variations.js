/* Update HS code and country of origin in the "Additional information" table when a variation is chosen. */
jQuery( function ( $ ) {
	var $form = $( 'form.variations_form' );
	if ( ! $form.length ) {
		return;
	}
	var fields = { ldhs_hs: '.ldhs-hs', ldhs_origin: '.ldhs-origin' };
	var initial = {};
	$.each( fields, function ( key, sel ) {
		initial[ key ] = $( sel ).first().text();
	} );
	function set( key, value ) {
		var $el = $( fields[ key ] );
		$el.text( value );
		$el.closest( 'tr' ).toggle( value !== '' );
	}
	$form.on( 'found_variation', function ( e, variation ) {
		$.each( fields, function ( key ) {
			if ( typeof variation[ key ] !== 'undefined' ) {
				set( key, variation[ key ] );
			}
		} );
	} );
	$form.on( 'reset_data', function () {
		$.each( fields, function ( key ) {
			set( key, initial[ key ] );
		} );
	} );
} );

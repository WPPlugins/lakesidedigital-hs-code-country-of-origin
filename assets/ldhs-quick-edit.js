/* Fill the quick edit fields with the product's own customs data. */
jQuery( function ( $ ) {
	if ( typeof inlineEditPost === 'undefined' ) {
		return;
	}
	var edit = inlineEditPost.edit;
	inlineEditPost.edit = function ( id ) {
		edit.apply( this, arguments );
		var postId = typeof id === 'object' ? parseInt( this.getId( id ), 10 ) : id;
		if ( ! postId ) {
			return;
		}
		var $data = $( '#post-' + postId ).find( '.ldhs-inline' );
		var $row = $( '#edit-' + postId );
		$row.find( 'input.ldhs-hs' ).val( $data.data( 'hs' ) || '' );
		$row.find( 'select.ldhs-origin' ).val( $data.data( 'origin' ) || '' );
		$row.find( 'input.ldhs-desc' ).val( $data.data( 'desc' ) || '' );
	};
} );

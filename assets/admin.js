/**
 * Shows the fields that belong to the chosen content source.
 */
( function () {
	var root = document.querySelector( '.wrap.citara' );
	if ( ! root ) {
		return;
	}
	var radios = root.querySelectorAll( 'input[name$="[source]"]' );

	function sync() {
		for ( var i = 0; i < radios.length; i++ ) {
			if ( radios[ i ].checked ) {
				root.setAttribute( 'data-source', radios[ i ].value );
			}
		}
	}

	for ( var i = 0; i < radios.length; i++ ) {
		radios[ i ].addEventListener( 'change', sync );
	}
	sync();
} )();

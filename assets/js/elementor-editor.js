/**
 * Runline – Elementor editor: the link under "Which bar" opens the chosen bar in the Runline editor
 * (or the list of bars for "The bar that is switched on").
 */
( function () {
	'use strict';

	function update( panel, model ) {
		var link = panel.$el.find( '.runline-edit-link' )[ 0 ];
		if ( ! link ) {
			return;
		}
		var id = parseInt( model.getSetting( 'bar_id' ), 10 ) || 0;
		link.href = link.getAttribute( 'data-base' ) + ( id ? '&bar=' + id : '' );
		link.textContent = link.getAttribute( id ? 'data-edit' : 'data-list' );
	}

	function start() {
		window.elementor.hooks.addAction( 'panel/open_editor/widget/runline', function ( panel, model ) {
			update( panel, model );
			model.get( 'settings' ).on( 'change:bar_id', function () {
				setTimeout( function () {
					update( panel, model );
				} );
			} );
			// The panel draws its controls again when a section opens: check the link before it is used.
			panel.$el.on( 'mouseenter focusin', '.runline-edit-link', function () {
				update( panel, model );
			} );
		} );
	}

	if ( window.elementor && window.elementor.hooks ) {
		start();
	} else if ( window.jQuery ) {
		window.jQuery( window ).on( 'elementor:init', start );
	}
} )();

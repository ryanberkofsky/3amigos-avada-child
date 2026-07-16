/**
 * 3 Amigos menu — per-dish photo toggle.
 *
 * Progressive enhancement: the dish name, description and the photo are all
 * already in the HTML. This only toggles the photo panel's collapsed state and
 * keeps ARIA in sync. Buttons are keyboard-operable natively (Enter / Space).
 */
( function () {
	'use strict';

	document.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest ? e.target.closest( '.amigos-menu__toggle' ) : null;
		if ( ! btn ) {
			return;
		}
		var panel = document.getElementById( btn.getAttribute( 'aria-controls' ) );
		var expanded = btn.getAttribute( 'aria-expanded' ) === 'true';
		btn.setAttribute( 'aria-expanded', expanded ? 'false' : 'true' );
		if ( panel ) {
			panel.classList.toggle( 'is-open', ! expanded );
		}
	} );
}() );

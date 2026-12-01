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

	/*
	 * Sticky jump-nav offset.
	 * Pin the jump-nav band just below whatever is currently fixed/sticky at
	 * the top of the viewport (Avada's sticky header container, the WP admin
	 * bar) — or at 0 when nothing is. Avada's header height changes with the
	 * breakpoint, and some header modes hide/shrink it on scroll, so this is
	 * re-measured on resize and (rAF-throttled) on scroll. Exposed as CSS
	 * variables; the layout itself stays in CSS.
	 */
	var navbar = document.querySelector( '.amigos-menu__navbar' );
	if ( ! navbar ) {
		return;
	}
	var root = document.documentElement;
	var CANDIDATES = '#wpadminbar, .fusion-sticky-container, .fusion-header-wrapper, .fusion-header, .fusion-tb-header > *, #side-header';
	var lastTop = -1;
	var lastH = -1;
	var queued = false;

	function pinnedHeaderBottom() {
		var bottom = 0;
		var els = document.querySelectorAll( CANDIDATES );
		for ( var i = 0; i < els.length; i++ ) {
			var el = els[ i ];
			if ( navbar.contains( el ) || el.contains( navbar ) ) {
				continue;
			}
			var cs = window.getComputedStyle( el );
			if ( ( cs.position !== 'fixed' && cs.position !== 'sticky' ) || cs.display === 'none' || cs.visibility === 'hidden' ) {
				continue;
			}
			var r = el.getBoundingClientRect();
			// Pinned at the top edge (allowing for an admin bar above it) and visible.
			if ( r.height > 0 && r.top <= 50 && r.bottom > 0 && r.bottom > bottom ) {
				bottom = r.bottom;
			}
		}
		return Math.round( bottom );
	}

	function update() {
		queued = false;
		var top = pinnedHeaderBottom();
		var h = navbar.offsetHeight;
		if ( top !== lastTop ) {
			root.style.setProperty( '--amigos-sticky-top', top + 'px' );
			lastTop = top;
		}
		if ( h !== lastH ) {
			root.style.setProperty( '--amigos-navbar-h', h + 'px' );
			lastH = h;
		}
		// Pinned state (adds the separating shadow).
		var stuck = navbar.getBoundingClientRect().top <= top + 1 && window.scrollY > 0;
		navbar.classList.toggle( 'is-stuck', stuck );
	}

	function queue() {
		if ( ! queued ) {
			queued = true;
			window.requestAnimationFrame( update );
		}
	}

	update();
	window.addEventListener( 'scroll', queue, { passive: true } );
	window.addEventListener( 'resize', queue );
	window.addEventListener( 'load', queue );
}() );

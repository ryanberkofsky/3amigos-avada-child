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
	 * Pin the jump-nav band just below whatever is CURRENTLY fixed/sticky at
	 * the top of the viewport (Avada's sticky header container, the WP admin
	 * bar) — or at 0 when nothing is. Avada can change the header's height
	 * once you scroll (sticky shrink / sticky-only containers, animated with
	 * CSS transitions), so a value measured at the top of the page is not
	 * trustworthy. The header is therefore measured in its live, scrolled
	 * state: every animation frame while scrolling, for a short settle window
	 * after scrolling stops (to catch a transition that finishes later), and
	 * whenever a header element resizes or ends a transition. Exposed as CSS
	 * variables; the layout itself stays in CSS (which pads in a small gap).
	 */
	var navbar = document.querySelector( '.amigos-menu__navbar' );
	if ( ! navbar ) {
		return;
	}
	var root = document.documentElement;
	var CANDIDATES = '#wpadminbar, .fusion-sticky-container, .fusion-header-wrapper, .fusion-header, .fusion-tb-header > *, #side-header';
	var SETTLE_MS = 700;
	var lastTop = -1;
	var lastH = -1;
	var settleUntil = 0;
	var rafId = 0;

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
			// Pinned at the top edge (allowing for an admin bar above it) and on screen.
			if ( r.height > 0 && r.top <= 60 && r.bottom > 0 && r.bottom > bottom ) {
				bottom = r.bottom;
			}
		}
		return Math.round( bottom * 100 ) / 100; // exact (fractional) edge: no seam, no overlap
	}

	function update() {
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
		var stuck = window.scrollY > 0 && navbar.getBoundingClientRect().top <= top + 1;
		navbar.classList.toggle( 'is-stuck', stuck );
	}

	// Measure every frame until the settle window has passed.
	function tick() {
		update();
		if ( Date.now() < settleUntil ) {
			rafId = window.requestAnimationFrame( tick );
		} else {
			rafId = 0;
		}
	}

	function kick() {
		settleUntil = Date.now() + SETTLE_MS;
		if ( ! rafId ) {
			rafId = window.requestAnimationFrame( tick );
		}
	}

	update();
	window.addEventListener( 'scroll', kick, { passive: true } );
	window.addEventListener( 'resize', kick );
	window.addEventListener( 'load', kick );
	// Header shrinking/growing after a scroll, or its own animations ending.
	document.addEventListener( 'transitionend', kick, true );
	document.addEventListener( 'animationend', kick, true );
	if ( window.ResizeObserver ) {
		var ro = new window.ResizeObserver( kick );
		var watched = document.querySelectorAll( CANDIDATES );
		for ( var j = 0; j < watched.length; j++ ) {
			if ( ! navbar.contains( watched[ j ] ) ) {
				ro.observe( watched[ j ], { box: 'border-box' } );
			}
		}
		ro.observe( navbar );
	}
}() );

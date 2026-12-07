/**
 * 3 Amigos menu — per-dish photo toggle, collapsible sections, jump-nav
 * scroll arrows and sticky offset.
 *
 * Progressive enhancement: all menu content is already in the HTML. This only
 * toggles collapsed states and keeps ARIA in sync. Buttons are
 * keyboard-operable natively (Enter / Space).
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
	 * Collapsible sections.
	 * Each pink section band is a <button aria-expanded aria-controls> inside
	 * the <h2> (Enter / Space work natively). Sections render expanded; a
	 * collapsed panel gets hidden="until-found", so browser find-in-page can
	 * still reveal it (the beforematch event re-syncs the button).
	 */
	function sectionToggle( section ) {
		return section ? section.querySelector( '.amigos-menu__section-toggle' ) : null;
	}

	function setSectionOpen( section, open ) {
		var btn = sectionToggle( section );
		if ( ! btn ) {
			return;
		}
		var panel = document.getElementById( btn.getAttribute( 'aria-controls' ) );
		btn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		section.classList.toggle( 'is-collapsed', ! open );
		if ( panel ) {
			if ( open ) {
				panel.removeAttribute( 'hidden' );
			} else {
				panel.setAttribute( 'hidden', 'until-found' );
			}
		}
	}

	// Expand the menu section a #hash points at (if it is collapsed).
	function openSectionForHash( hash ) {
		if ( ! hash || hash.length < 2 ) {
			return null;
		}
		var target = null;
		try {
			target = document.getElementById( decodeURIComponent( hash.slice( 1 ) ) );
		} catch ( err ) {
			return null;
		}
		var section = target && target.closest ? target.closest( '.amigos-menu__section' ) : null;
		if ( section && section.classList.contains( 'is-collapsed' ) ) {
			setSectionOpen( section, true );
		}
		return section;
	}

	document.addEventListener( 'click', function ( e ) {
		if ( ! e.target.closest ) {
			return;
		}
		var btn = e.target.closest( '.amigos-menu__section-toggle' );
		if ( btn ) {
			var section = btn.closest( '.amigos-menu__section' );
			setSectionOpen( section, btn.getAttribute( 'aria-expanded' ) !== 'true' );
			return;
		}
		// Jump-nav: expand the target first; the browser's own anchor jump runs
		// after this handler, so it scrolls to the expanded section, using the
		// section's scroll-margin-top (sticky header + nav band offset).
		var link = e.target.closest( '.amigos-menu__nav-link' );
		if ( link ) {
			openSectionForHash( link.hash );
		}
	} );

	document.addEventListener( 'beforematch', function ( e ) {
		var section = e.target.closest ? e.target.closest( '.amigos-menu__section' ) : null;
		if ( section ) {
			setSectionOpen( section, true );
		}
	}, true );

	// Links from elsewhere (/menu/#tacos) or the back button. Expanding only
	// grows the target below its own heading, so the browser's jump still lands.
	window.addEventListener( 'hashchange', function () {
		openSectionForHash( window.location.hash );
	} );
	openSectionForHash( window.location.hash );

	/*
	 * Jump-nav scroll arrows: big prev/next buttons over the ends of the pill
	 * row, each shown only while the row can scroll further that way.
	 */
	( function () {
		var nav = document.querySelector( '.amigos-menu__nav' );
		var prev = document.querySelector( '.amigos-menu__nav-arrow--prev' );
		var next = document.querySelector( '.amigos-menu__nav-arrow--next' );
		if ( ! nav || ! prev || ! next ) {
			return;
		}
		var reduce = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

		function sync() {
			var max = nav.scrollWidth - nav.clientWidth;
			prev.hidden = nav.scrollLeft <= 2;
			next.hidden = nav.scrollLeft >= max - 2;
		}
		function step( dir ) {
			nav.scrollBy( { left: dir * Math.max( 120, nav.clientWidth * 0.7 ), behavior: reduce ? 'auto' : 'smooth' } );
		}
		prev.addEventListener( 'click', function () { step( -1 ); } );
		next.addEventListener( 'click', function () { step( 1 ); } );
		nav.addEventListener( 'scroll', sync, { passive: true } );
		window.addEventListener( 'resize', sync );
		window.addEventListener( 'load', sync );
		if ( window.ResizeObserver ) {
			new window.ResizeObserver( sync ).observe( nav );
		}
		sync();
	}() );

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

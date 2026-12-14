/**
 * 3 Amigos menu — per-dish photo toggle, collapsible sections (mobile),
 * desktop side-nav + scroll-spy, jump-nav scroll arrows (mobile) and the
 * sticky header offset.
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

	// One breakpoint for the whole menu (matches custom.css): above it the
	// desktop side-nav layout, at or below it the mobile layout.
	var MOBILE = window.matchMedia ? window.matchMedia( '(max-width: 980px)' ) : { matches: true };
	var REDUCED = window.matchMedia ? window.matchMedia( '(prefers-reduced-motion: reduce)' ) : { matches: false };

	/*
	 * Collapsible sections — MOBILE ONLY.
	 * The server renders each pink band as a plain <h2 data-panel>. At mobile
	 * width the name is wrapped in a <button aria-expanded aria-controls> with
	 * a chevron (Enter / Space work natively); on desktop the button is removed
	 * again and every section is open. Sections start expanded; a collapsed
	 * panel gets hidden="until-found", so browser find-in-page can still reveal
	 * it (the beforematch event re-syncs the button).
	 */
	function mountSectionToggles() {
		var heads = document.querySelectorAll( '.amigos-menu__section-title[data-panel]' );
		// A single-section page (e.g. Kids) has nothing to collapse.
		if ( heads.length < 2 ) {
			return;
		}
		for ( var i = 0; i < heads.length; i++ ) {
			var h = heads[ i ];
			if ( h.querySelector( '.amigos-menu__section-toggle' ) ) {
				continue;
			}
			var btn = document.createElement( 'button' );
			btn.type = 'button';
			btn.className = 'amigos-menu__section-toggle';
			btn.setAttribute( 'aria-expanded', 'true' );
			btn.setAttribute( 'aria-controls', h.getAttribute( 'data-panel' ) );
			while ( h.firstChild ) {
				btn.appendChild( h.firstChild );
			}
			var chev = document.createElement( 'span' );
			chev.className = 'amigos-menu__chevron';
			chev.setAttribute( 'aria-hidden', 'true' );
			btn.appendChild( chev );
			h.appendChild( btn );
		}
	}

	function unmountSectionToggles() {
		var btns = document.querySelectorAll( '.amigos-menu__section-toggle' );
		for ( var i = 0; i < btns.length; i++ ) {
			var btn = btns[ i ];
			var section = btn.closest( '.amigos-menu__section' );
			setSectionOpen( section, true );
			var chev = btn.querySelector( '.amigos-menu__chevron' );
			if ( chev ) {
				btn.removeChild( chev );
			}
			var h = btn.parentNode;
			while ( btn.firstChild ) {
				h.insertBefore( btn.firstChild, btn );
			}
			h.removeChild( btn );
		}
	}

	function syncSectionToggles() {
		if ( MOBILE.matches ) {
			mountSectionToggles();
		} else {
			unmountSectionToggles();
		}
	}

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
	syncSectionToggles();
	if ( MOBILE.addEventListener ) {
		MOBILE.addEventListener( 'change', syncSectionToggles );
	}
	openSectionForHash( window.location.hash );

	/*
	 * Desktop side-nav (> 980px).
	 * Clicking a link scrolls to its section (smooth unless the user prefers
	 * reduced motion); the section's scroll-margin-top keeps the heading clear
	 * of Avada's sticky header. Scroll-spy: an IntersectionObserver watches an
	 * "active zone" from just below the sticky header down to 45% of the
	 * viewport; the first section in it is the current one (aria-current).
	 * The zone is rebuilt whenever the measured header offset changes.
	 */
	( function () {
		var side = document.querySelector( '.amigos-menu__sidenav' );
		if ( ! side || ! window.IntersectionObserver ) {
			return;
		}
		var links = side.querySelectorAll( '.amigos-menu__sidenav-link' );
		var sections = [];
		var linkFor = {};
		for ( var i = 0; i < links.length; i++ ) {
			var sec = document.getElementById( links[ i ].hash.slice( 1 ) );
			if ( sec ) {
				sections.push( sec );
				linkFor[ sec.id ] = links[ i ];
			}
		}
		var visible = [];
		var io = null;
		var current = '';
		var lockUntil = 0;

		function keepLinkInView( a ) {
			if ( side.scrollHeight <= side.clientHeight ) {
				return;
			}
			var r = a.getBoundingClientRect();
			var sr = side.getBoundingClientRect();
			if ( r.top < sr.top + 8 || r.bottom > sr.bottom - 8 ) {
				side.scrollTop += ( r.top - sr.top ) - ( side.clientHeight - r.height ) / 2;
			}
		}

		function setCurrent( id ) {
			if ( ! id || id === current ) {
				return;
			}
			current = id;
			for ( var k = 0; k < links.length; k++ ) {
				if ( links[ k ] === linkFor[ id ] ) {
					links[ k ].setAttribute( 'aria-current', 'true' );
				} else {
					links[ k ].removeAttribute( 'aria-current' );
				}
			}
			keepLinkInView( linkFor[ id ] );
		}

		function pick() {
			if ( Date.now() < lockUntil || ! visible.length ) {
				return;
			}
			var inZone = sections.filter( function ( s ) {
				return visible.indexOf( s ) !== -1;
			} );
			if ( ! inZone.length ) {
				return;
			}
			// Page can't scroll any further: the lowest section in the zone wins
			// (otherwise a short last section could never become current).
			var atEnd = window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 2;
			setCurrent( ( atEnd ? inZone[ inZone.length - 1 ] : inZone[ 0 ] ).id );
		}

		function build() {
			if ( io ) {
				io.disconnect();
				io = null;
			}
			visible = [];
			if ( MOBILE.matches ) {
				return;
			}
			var top = parseFloat( window.getComputedStyle( document.documentElement ).getPropertyValue( '--amigos-sticky-top' ) ) || 0;
			io = new window.IntersectionObserver( function ( entries ) {
				entries.forEach( function ( en ) {
					var at = visible.indexOf( en.target );
					if ( en.isIntersecting && at === -1 ) {
						visible.push( en.target );
					} else if ( ! en.isIntersecting && at !== -1 ) {
						visible.splice( at, 1 );
					}
				} );
				pick();
			}, { rootMargin: '-' + Math.round( top + 16 ) + 'px 0px -55% 0px' } );
			sections.forEach( function ( s ) {
				io.observe( s );
			} );
		}

		side.addEventListener( 'click', function ( e ) {
			var a = e.target.closest ? e.target.closest( '.amigos-menu__sidenav-link' ) : null;
			var target = a ? document.getElementById( a.hash.slice( 1 ) ) : null;
			if ( ! target ) {
				return;
			}
			e.preventDefault();
			var smooth = ! REDUCED.matches;
			setCurrent( target.id );
			lockUntil = Date.now() + ( smooth ? 1500 : 100 );
			target.scrollIntoView( { behavior: smooth ? 'smooth' : 'auto', block: 'start' } );
			if ( window.history && window.history.pushState ) {
				window.history.pushState( null, '', a.hash );
			}
			// Move keyboard focus to the section heading (no extra scroll).
			var h = target.querySelector( '.amigos-menu__section-title' );
			if ( h ) {
				h.setAttribute( 'tabindex', '-1' );
				h.focus( { preventScroll: true } );
			}
		} );
		window.addEventListener( 'scrollend', function () {
			lockUntil = 0;
			pick();
		} );
		document.addEventListener( 'amigos:stickytop', build );
		if ( MOBILE.addEventListener ) {
			MOBILE.addEventListener( 'change', build );
		}
		build();

		/*
		 * Collapse toggle (desktop only; the whole aside is hidden on mobile).
		 * Expanded by default. Collapsed hides the nav and narrows the column
		 * to a slim tab (CSS: .is-side-collapsed). The choice is remembered per
		 * browser; an inline script in the markup applies a saved "collapsed"
		 * before first paint, and this syncs the button and nav to it.
		 * Scroll-spy keeps running while collapsed, so on reopen the current
		 * section is already highlighted; it is scrolled into view.
		 */
		var toggle = document.querySelector( '.amigos-menu__side-toggle' );
		var layout = side.closest ? side.closest( '.amigos-menu__layout' ) : null;
		if ( toggle && layout ) {
			var KEY = 'amigosSidenav';
			var applyState = function ( collapsed ) {
				layout.classList.toggle( 'is-side-collapsed', collapsed );
				toggle.setAttribute( 'aria-expanded', collapsed ? 'false' : 'true' );
				side.hidden = collapsed;
			};
			applyState( layout.classList.contains( 'is-side-collapsed' ) );
			toggle.hidden = false;
			toggle.addEventListener( 'click', function () {
				var collapse = toggle.getAttribute( 'aria-expanded' ) === 'true';
				// The content column changes width, so text reflows. Keep the
				// reader's place: pin the first section still on screen to the
				// same spot before and after the change.
				var top = parseFloat( window.getComputedStyle( document.documentElement ).getPropertyValue( '--amigos-sticky-top' ) ) || 0;
				var anchor = null;
				for ( var s = 0; s < sections.length; s++ ) {
					if ( sections[ s ].getBoundingClientRect().bottom > top + 16 ) {
						anchor = sections[ s ];
						break;
					}
				}
				var before = anchor ? anchor.getBoundingClientRect().top : 0;
				var frac = anchor ? ( top + 16 - before ) / Math.max( 1, anchor.offsetHeight ) : 0;
				applyState( collapse );
				if ( anchor ) {
					lockUntil = Date.now() + 200;
					var r = anchor.getBoundingClientRect();
					// Inside the section: keep the same relative position in it.
					var want = before < top + 16 ? top + 16 - frac * anchor.offsetHeight : before;
					window.scrollBy( { top: r.top - want, behavior: 'instant' } );
				}
				try {
					window.localStorage.setItem( KEY, collapse ? 'collapsed' : 'expanded' );
				} catch ( err ) {}
				if ( ! collapse && current && linkFor[ current ] ) {
					keepLinkInView( linkFor[ current ] );
				}
				// Column width changed: let anything measuring layout re-run.
				window.dispatchEvent( new Event( 'resize' ) );
			} );
		}
	}() );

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
		var reduce = REDUCED.matches;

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
			// Desktop side-nav scroll-spy rebuilds its active zone from this.
			document.dispatchEvent( new window.CustomEvent( 'amigos:stickytop' ) );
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

/**
 * Back-to-top button: moved to <body> (so position:fixed is never trapped by
 * a transformed builder container), shown after ~one viewport of scrolling,
 * scrolls to the top smoothly (instantly with prefers-reduced-motion), then
 * moves focus to the page heading so keyboard users land at the top too.
 */
( function () {
	var btn = document.querySelector( '.amigos-totop' );
	if ( ! btn ) {
		return;
	}
	document.body.appendChild( btn );
	var reduce = window.matchMedia( '(prefers-reduced-motion: reduce)' );
	var ticking = false;
	function update() {
		ticking = false;
		btn.classList.toggle( 'is-visible', window.pageYOffset > window.innerHeight * 0.9 );
	}
	window.addEventListener( 'scroll', function () {
		if ( ! ticking ) {
			ticking = true;
			window.requestAnimationFrame( update );
		}
	}, { passive: true } );
	window.addEventListener( 'resize', update );
	update();
	btn.addEventListener( 'click', function () {
		window.scrollTo( { top: 0, behavior: reduce.matches ? 'auto' : 'smooth' } );
		var target = document.querySelector( 'h1.amigos-page-title' ) || document.querySelector( '.amigos-menu' );
		if ( target ) {
			if ( ! target.hasAttribute( 'tabindex' ) ) {
				target.setAttribute( 'tabindex', '-1' );
			}
			target.focus( { preventScroll: true } );
		}
	} );
}() );

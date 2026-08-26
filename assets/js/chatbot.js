/**
 * 3 Amigos — simulated demo chatbot.
 *
 * Scripted only: matches the visitor's text against keyword sets defined in
 * PHP and replies with canned copy. No network calls, no AI, nothing stored.
 * The panel is labelled as a demo throughout.
 *
 * Closing: the X button, Escape, or clicking the backdrop. Closing collapses
 * the panel but leaves the launcher in place — during a client demo the bot
 * needs to be reopenable, so "close" deliberately does not hide it for good.
 */
( function () {
	'use strict';

	var cfg = window.AmigosBot;
	var mount = document.getElementById( 'amigos-bot' );
	if ( ! cfg || ! mount || ! cfg.intents ) {
		return;
	}
	var S = cfg.strings;

	/* ---------- build ---------- */
	var launcher = document.createElement( 'button' );
	launcher.type = 'button';
	launcher.className = 'amigos-bot__launcher';
	launcher.setAttribute( 'aria-expanded', 'false' );
	launcher.setAttribute( 'aria-label', S.open );
	launcher.innerHTML =
		'<span class="amigos-bot__launcher-icon" aria-hidden="true">' +
		'<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
		'<path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg></span>' +
		'<span class="amigos-bot__launcher-badge">' + esc( S.demoNote.split( '—' )[ 0 ].trim() ) + '</span>';

	var panel = document.createElement( 'div' );
	panel.className = 'amigos-bot__panel';
	panel.setAttribute( 'role', 'dialog' );
	panel.setAttribute( 'aria-modal', 'false' );
	panel.setAttribute( 'aria-label', S.title );
	panel.hidden = true;
	panel.innerHTML =
		'<header class="amigos-bot__head">' +
			'<div class="amigos-bot__id">' +
				'<span class="amigos-bot__avatar" aria-hidden="true">🌮</span>' +
				'<span><span class="amigos-bot__title">' + esc( S.title ) + '</span>' +
				'<span class="amigos-bot__sub">' + esc( S.subtitle ) + '</span></span>' +
			'</div>' +
			'<button type="button" class="amigos-bot__close" aria-label="' + esc( S.close ) + '">&times;</button>' +
		'</header>' +
		'<p class="amigos-bot__demo">' + esc( S.demoNote ) + '</p>' +
		'<div class="amigos-bot__log" role="log" aria-live="polite"></div>' +
		'<div class="amigos-bot__chips"></div>' +
		'<form class="amigos-bot__form">' +
			'<input class="amigos-bot__input" type="text" autocomplete="off" placeholder="' + esc( S.placeholder ) + '" aria-label="' + esc( S.placeholder ) + '">' +
			'<button type="submit" class="amigos-bot__send">' + esc( S.send ) + '</button>' +
		'</form>';

	var backdrop = document.createElement( 'div' );
	backdrop.className = 'amigos-bot__backdrop';
	backdrop.hidden = true;

	mount.appendChild( backdrop );
	mount.appendChild( panel );
	mount.appendChild( launcher );

	var log = panel.querySelector( '.amigos-bot__log' );
	var chips = panel.querySelector( '.amigos-bot__chips' );
	var form = panel.querySelector( '.amigos-bot__form' );
	var input = panel.querySelector( '.amigos-bot__input' );

	function esc( s ) {
		return String( s == null ? '' : s ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	}

	/* ---------- messages ---------- */
	function addMsg( who, text, actions ) {
		var row = document.createElement( 'div' );
		row.className = 'amigos-bot__msg amigos-bot__msg--' + who;
		var html = '<span class="amigos-bot__who">' + esc( who === 'you' ? S.you : S.bot ) + '</span>' +
			'<span class="amigos-bot__bubble">' + esc( text ) + '</span>';
		if ( actions && actions.length ) {
			html += '<span class="amigos-bot__actions">' + actions.map( function ( a ) {
				return '<a class="amigos-bot__action" href="' + esc( a.url ) + '">' + esc( a.label ) + '</a>';
			} ).join( '' ) + '</span>';
		}
		row.innerHTML = html;
		log.appendChild( row );
		log.scrollTop = log.scrollHeight;
	}

	function typing() {
		var row = document.createElement( 'div' );
		row.className = 'amigos-bot__msg amigos-bot__msg--bot amigos-bot__msg--typing';
		row.innerHTML = '<span class="amigos-bot__who">' + esc( S.bot ) + '</span>' +
			'<span class="amigos-bot__bubble"><i></i><i></i><i></i></span>';
		log.appendChild( row );
		log.scrollTop = log.scrollHeight;
		return row;
	}

	/* ---------- matching ---------- */
	function norm( s ) {
		s = String( s || '' ).toLowerCase();
		// Strip accents so "réservation" matches "reserv" and "où" matches "ou".
		if ( s.normalize ) { s = s.normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, "" ); }
		return s;
	}

	function match( text ) {
		var q = norm( text );
		var best = null;
		var bestScore = 0;
		cfg.intents.forEach( function ( intent ) {
			var score = 0;
			( intent.keys || [] ).forEach( function ( k ) {
				if ( q.indexOf( norm( k ) ) !== -1 ) { score += 2; }
			} );
			// Location names count as a weaker signal.
			if ( intent.keys_any ) {
				norm( intent.keys_any ).split( ',' ).forEach( function ( name ) {
					name = name.trim();
					if ( name && q.indexOf( name ) !== -1 ) { score += 1; }
				} );
			}
			if ( score > bestScore ) { bestScore = score; best = intent; }
		} );
		return bestScore > 0 ? best : null;
	}

	function respond( text ) {
		var t = typing();
		var intent = match( text );
		setTimeout( function () {
			t.remove();
			if ( intent ) {
				addMsg( 'bot', intent.reply, intent.actions );
			} else {
				addMsg( 'bot', S.fallback );
			}
		}, 420 + Math.min( 500, text.length * 12 ) );
	}

	/* ---------- chips ---------- */
	cfg.intents.forEach( function ( intent ) {
		var b = document.createElement( 'button' );
		b.type = 'button';
		b.className = 'amigos-bot__chip';
		b.textContent = intent.chip;
		b.addEventListener( 'click', function () {
			addMsg( 'you', intent.chip );
			respond( intent.chip );
		} );
		chips.appendChild( b );
	} );

	/* ---------- open / close ---------- */
	var started = false;
	function open() {
		panel.hidden = false;
		backdrop.hidden = false;
		launcher.setAttribute( 'aria-expanded', 'true' );
		mount.classList.add( 'is-open' );
		if ( ! started ) {
			started = true;
			addMsg( 'bot', S.greeting );
		}
		setTimeout( function () { input.focus(); }, 60 );
	}
	function close() {
		panel.hidden = true;
		backdrop.hidden = true;
		launcher.setAttribute( 'aria-expanded', 'false' );
		mount.classList.remove( 'is-open' );
		launcher.focus();
	}

	launcher.addEventListener( 'click', function () {
		if ( panel.hidden ) { open(); } else { close(); }
	} );
	panel.querySelector( '.amigos-bot__close' ).addEventListener( 'click', close );
	backdrop.addEventListener( 'click', close );
	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key && ! panel.hidden ) { close(); }
	} );

	form.addEventListener( 'submit', function ( e ) {
		e.preventDefault();
		var v = input.value.trim();
		if ( ! v ) { return; }
		addMsg( 'you', v );
		input.value = '';
		respond( v );
	} );

}() );

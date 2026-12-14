( function () {
	'use strict';
	var text = window.ELGQR_TABS_TEXT || {};
	var groups = new Map();
	var styles = new Set();
	var stopped = false;
	var attempts = 0;
	var fullPage = null;
	var controller = null;

	function selectedPlaceholder( state ) {
		var button = state.tabs.querySelector( '[role="tab"][aria-selected="true"]' );
		var panel = button && document.getElementById( button.getAttribute( 'aria-controls' ) );
		return panel && panel.querySelector( '.elgqr-deferred' );
	}

	function styleKey( node ) {
		return node.tagName === 'LINK' ? node.href : node.textContent;
	}

	async function adoptStyles( parsed ) {
		var waits = [];
		parsed.querySelectorAll( 'link[rel="stylesheet"], style' ).forEach( function ( node ) {
			var key = styleKey( node );
			if ( styles.has( key ) ) { return; }
			var copy = node.cloneNode( true );
			if ( node.tagName === 'LINK' ) {
				waits.push( new Promise( function ( resolve, reject ) {
					var timer = window.setTimeout( fail, 15000 );
					function fail() { window.clearTimeout( timer ); copy.remove(); reject( new Error( 'stylesheet' ) ); }
					copy.onload = function () { window.clearTimeout( timer ); styles.add( key ); resolve(); };
					copy.onerror = fail;
				} ) );
			} else { styles.add( key ); }
			document.head.appendChild( copy );
		} );
		await Promise.all( waits );
	}

	function nativeContent( parsed, id ) {
		if ( ! /^[a-z0-9_-]{1,64}$/.test( id || '' ) ) { throw new Error( 'identity' ); }
		var candidates = parsed.querySelectorAll( '.elementor-element-' + id );
		if ( candidates.length !== 1 ) { throw new Error( 'identity' ); }
		var content = candidates[0];
		if ( ! content.matches( '.elementor-widget-loop-grid, .elementor-widget-loop-carousel' ) || content.querySelector( '.elgqr-deferred' ) ) { throw new Error( 'widget' ); }
		// Only import the admitted native Loop, never the document's scripts.
		if ( content.querySelector( 'script' ) ) { throw new Error( 'assets' ); }
		return content;
	}

	function completePage() {
		if ( fullPage ) { return fullPage; }
		controller = new AbortController();
		var requestController = controller;
		var timer = window.setTimeout( function () { requestController.abort(); }, 30000 );
		var request = ( async function () {
			var url = new URL( window.location.href );
			url.hash = '';
			url.searchParams.delete( 'elgqr_full' );
			url.searchParams.delete( 'elgqr_tab' );
			// Normal URL lets the existing page-cache owner store the complete response.
			var response = await fetch( url.href, { credentials: 'same-origin', cache: 'reload', headers: { 'X-ELGQR-Full': '1' }, signal: requestController.signal } );
			if ( ! response.ok || new URL( response.url ).origin !== window.location.origin ) { throw new Error( 'response' ); }
			var html = await response.text();
			if ( html.length > 16000000 ) { throw new Error( 'size' ); }
			var parsed = new DOMParser().parseFromString( html, 'text/html' );
			document.querySelectorAll( '.elgqr-deferred' ).forEach( function ( placeholder ) { nativeContent( parsed, placeholder.dataset.elgqrWidget ); } );
			await adoptStyles( parsed );
			return parsed;
		}() ).finally( function () { window.clearTimeout( timer ); } );
		fullPage = request;
		request.catch( function () { if ( fullPage === request ) { fullPage = null; } } );
		return request;
	}

	async function load( state, placeholder ) {
		if ( state.loading || state.disposed || ! placeholder || placeholder.dataset.elgqrState === 'error' || stopped ) { return; }
		var panel = placeholder.closest( '[role="tabpanel"]' );
		var wrapper = placeholder.closest( '.elementor-widget' );
		var id = placeholder.dataset.elgqrWidget;
		var key = placeholder.dataset.elgqrTab;
		if ( ! wrapper || ! /^[a-z0-9_-]{1,64}$/.test( id || '' ) || ! /^\d+:[a-z0-9_-]{1,64}:[a-z0-9_-]{1,64}$/.test( key || '' ) ) { return; }
		state.loading = true;
		placeholder.dataset.elgqrState = 'pending';
		panel.setAttribute( 'aria-busy', 'true' );
		// Start the request immediately; fast/cached content should not flash a loader.
		var reveal = window.setTimeout( function () {
			if ( ! stopped && ! state.disposed && wrapper.isConnected ) {
				placeholder.dataset.elgqrState = 'loading';
				placeholder.querySelector( '[role="status"]' ).textContent = text.loading;
			}
		}, 150 );
		try {
			var content = nativeContent( await completePage(), id );
			if ( stopped || state.disposed || ! wrapper.isConnected ) { return; }
			if ( ! window.elementorFrontend || ! window.elementorFrontend.elementsHandler || ! window.jQuery ) { throw new Error( 'frontend' ); }
			var inserted = document.importNode( content, true );
			wrapper.replaceWith( inserted );
			[ inserted ].concat( Array.from( inserted.querySelectorAll( '.elementor-element' ) ) ).forEach( function ( node ) {
				window.elementorFrontend.elementsHandler.runReadyTrigger( window.jQuery( node ) );
			} );
		} catch ( error ) {
			if ( ! stopped && ! state.disposed && wrapper.isConnected ) {
				placeholder.dataset.elgqrState = 'error';
				placeholder.querySelector( '[role="status"]' ).textContent = text.error;
				if ( ! placeholder.querySelector( 'button' ) ) {
					var retry = document.createElement( 'button' );
					retry.type = 'button'; retry.textContent = text.retry;
					retry.addEventListener( 'click', function () { delete placeholder.dataset.elgqrState; load( state, placeholder ); } );
					placeholder.appendChild( retry );
				}
			}
		} finally {
			window.clearTimeout( reveal );
			panel.removeAttribute( 'aria-busy' );
			state.loading = false;
			if ( ! state.tabs.querySelector( '.elgqr-deferred' ) ) { state.observer.disconnect(); }
			var next = selectedPlaceholder( state );
			if ( next && next !== placeholder ) { load( state, next ); }
		}
	}

	function start() {
		if ( stopped ) { return; }
		attempts += 1;
		var ready = window.ELGQR_TABS_READY && Array.from( groups.keys() ).every( function ( tabs ) { return tabs.classList.contains( 'e-activated' ); } );
		if ( ! ready ) {
			if ( attempts < 100 ) { window.setTimeout( start, 100 ); }
			return;
		}
		groups.forEach( function ( state ) {
			state.observer = new MutationObserver( function () { load( state, selectedPlaceholder( state ) ); } );
			state.observer.observe( state.tabs, { subtree: true, attributes: true, attributeFilter: [ 'aria-selected' ] } );
			load( state, selectedPlaceholder( state ) );
		} );
		// Give the native first/selected panel a paint before preparing all other Tabs.
		window.requestAnimationFrame( function () {
			window.requestAnimationFrame( function () {
				if ( ! stopped ) { completePage().catch( function () {} ); }
			} );
		} );
	}

	function initialize() {
		document.querySelectorAll( 'link[rel="stylesheet"], style' ).forEach( function ( s ) { styles.add( styleKey( s ) ); } );
		document.querySelectorAll( '.elgqr-deferred' ).forEach( function ( placeholder ) {
			var tabs = placeholder.closest( '.e-n-tabs' );
			if ( tabs && ! groups.has( tabs ) ) { groups.set( tabs, { tabs: tabs, loading: false } ); }
		} );
		if ( groups.size ) { start(); }
	}
	window.addEventListener( 'pagehide', function () {
		stopped = true;
		if ( controller ) { controller.abort(); }
		fullPage = null;
		groups.forEach( function ( state ) { state.disposed = true; if ( state.observer ) { state.observer.disconnect(); } } );
	} );
	window.addEventListener( 'pageshow', function ( event ) {
		if ( event.persisted ) { stopped = false; attempts = 0; groups.clear(); initialize(); }
	} );
	if ( document.readyState === 'loading' ) { document.addEventListener( 'DOMContentLoaded', initialize ); } else { initialize(); }
}() );

( function () {
	'use strict';

	/*
	 * Archive toolbar dressing.
	 *
	 * The filter drawer itself is WooCommerce 11's product-filters overlay
	 * (overlayMode: always) — opening, closing, focus and backdrop all come
	 * from its interactivity bindings. This script only re-skins what Woo
	 * renders for an English storefront into the Persian mockup:
	 *
	 *  - the toolbar button reads «فیلتر» instead of "Filter products",
	 *  - the drawer header gets a back arrow and a «حذف فیلترها» link that
	 *    drops every filter param but keeps the current sort,
	 *  - the footer button reads «اعمال فیلترها».
	 *
	 * Everything here is cosmetic: with the script blocked the drawer still
	 * opens, filters still apply, and Woo's own strings show instead.
	 *
	 * The re-skin has to survive re-renders: the overlay lives inside an
	 * interactivity root, and Woo rebuilds parts of it whenever filter state
	 * changes (which is exactly when the mockup's header matters). A
	 * MutationObserver re-applies the dressing; every step is guarded so the
	 * observer settles instead of feeding on itself.
	 */

	// Query params Woo's filters write to the URL. Anything matching is a
	// filter selection; everything else (orderby, paged, …) is kept.
	var FILTER_PARAM = /^(?:wcp-\d+-)?(?:on_sale$|filter_|min_price$|max_price$|rating_filter$|query_type_)/;

	function cleanArchiveUrl() {
		var url = new URL( window.location.href );
		url.hash = '';
		// Clearing filters lands on the first page, wherever the shopper is.
		url.pathname = url.pathname.replace( /\/page\/\d+(?=\/|$)/, '' ) || '/';
		var kept = new URLSearchParams();
		url.searchParams.forEach( function ( value, key ) {
			if ( ! FILTER_PARAM.test( key ) ) {
				kept.set( key, value );
			}
		} );
		url.search = kept.toString();
		return url.pathname + url.search;
	}

	function setText( node, text ) {
		// Only write on a real change: textContent assignment is itself a
		// mutation, and the observer below would otherwise loop forever.
		if ( node && node.textContent !== text ) {
			node.textContent = text;
		}
	}

	function dressOverlay( wrapper ) {
		setText( wrapper.querySelector( '.wc-block-product-filters__open-overlay span' ), 'فیلتر' );
		setText( wrapper.querySelector( '.wc-block-product-filters__apply span' ), 'اعمال فیلترها' );

		var header = wrapper.querySelector( '.wc-block-product-filters__overlay-header' );
		var close = wrapper.querySelector( '.wc-block-product-filters__close-overlay' );
		if ( ! header || ! close ) {
			return;
		}

		// Swap the close X for the mockup's back arrow. The drawer slides in
		// from the right in RTL, so "back" points right. The marker attribute
		// dies with the node whenever Woo rebuilds the header, which is the
		// signal to swap again.
		var icon = close.querySelector( 'svg' );
		if ( icon && ! close.hasAttribute( 'data-oo-back' ) ) {
			icon.innerHTML = '<path d="M9.5 5.5 16 12l-6.5 6.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>';
			close.setAttribute( 'data-oo-back', '1' );
			close.setAttribute( 'title', 'بازگشت' );
		}

		// The header is flex-flow: row-reverse, so inserting before the close
		// button puts the arrow on the inline-start edge and the link beside it.
		if ( ! header.querySelector( '.oo-filters-clear' ) ) {
			var clear = document.createElement( 'a' );
			clear.className = 'oo-filters-clear';
			clear.href = cleanArchiveUrl();
			clear.textContent = 'حذف فیلترها';
			header.insertBefore( clear, close );
		}
	}

	/*
	 * Sort feedback. Woo's interactivity router paints its thin loading bar
	 * during filter navigations, but on sort changes the bar stays parked in
	 * its finished state while the grid silently re-orders once the fetch
	 * lands — on a real connection the control looks dead for seconds. Draw
	 * the same bar ourselves while a sort navigation is in flight and retire
	 * it when the router swaps the products in (it keeps the grid element
	 * and replaces its children, so the first mutation is the done signal).
	 */
	function initSortLoader() {
		var grid = document.querySelector( '.oo-archive-grid' );
		var select = document.querySelector( '.oo-archive-toolbar select' );
		if ( ! grid || ! select ) {
			return;
		}
		var bar = null;
		var timer = 0;

		function retire() {
			clearTimeout( timer );
			if ( ! bar ) {
				return;
			}
			var el = bar;
			bar = null;
			el.classList.add( 'is-done' );
			setTimeout( function () {
				el.remove();
			}, 600 );
		}

		select.addEventListener( 'change', function () {
			if ( bar ) {
				return;
			}
			bar = document.createElement( 'div' );
			bar.className = 'oo-sort-loader';
			bar.setAttribute( 'aria-hidden', 'true' );
			document.body.appendChild( bar );
			// The router keeps the page alive even when the fetch fails; the
			// bar must never outlive the navigation it belongs to.
			timer = setTimeout( retire, 10000 );
		} );

		// The router keeps the grid element and swaps the product list inside
		// it (a nested <ul>, not a direct child), so watch the whole subtree;
		// retire() no-ops unless a sort navigation is actually in flight.
		new MutationObserver( retire ).observe( grid, { childList: true, subtree: true } );
	}

	function init() {
		initSortLoader();
		var wrapper = document.querySelector( '.oo-toolbar-filters' );
		if ( ! wrapper ) {
			return;
		}
		dressOverlay( wrapper );
		new MutationObserver( function () {
			dressOverlay( wrapper );
		} ).observe( wrapper, { childList: true, subtree: true } );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
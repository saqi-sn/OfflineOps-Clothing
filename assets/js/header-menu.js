( function () {
	'use strict';

	var mobile = window.matchMedia( '(max-width: 760px), (pointer: coarse)' );

	document.querySelectorAll( '.oo-header__toggle' ).forEach( function ( toggle ) {
		var dialog = document.getElementById( toggle.getAttribute( 'aria-controls' ) );
		// The toggle lives in the header's tools zone now, not beside the nav,
		// so the nav is found through the toggle's data-nav hook (the flat
		// nextElementSibling lookup only worked while they were adjacent).
		var nav = ( toggle.dataset.nav && document.getElementById( toggle.dataset.nav ) ) || toggle.nextElementSibling;
		if ( ! dialog || ! dialog.showModal || ! nav ) {
			return;
		}
		// A comment marks the nav's home position: opening the drawer moves the
		// nav into the dialog, closing puts it back exactly where it belonged.
		var navSlot = document.createComment( '' );
		nav.before( navSlot );

		nav.querySelectorAll( '.menu-item-has-children' ).forEach( function ( item, index ) {
			var link = item.querySelector( ':scope > a' );
			var submenu = item.querySelector( ':scope > .sub-menu' );
			if ( ! link || ! submenu ) {
				return;
			}
			var disclosure = document.createElement( 'button' );
			var id = dialog.id + '-submenu-' + index;
			submenu.id = id;
			disclosure.type = 'button';
			disclosure.className = 'oo-header__disclosure';
			disclosure.setAttribute( 'aria-label', nav.dataset.submenuLabel + ' ' + link.textContent.trim() );
			disclosure.setAttribute( 'aria-controls', id );
			// Submenus start open on the mobile drawer per the client's request:
			// the full catalogue is one scroll away, and the chevron still
			// collapses a branch for shoppers who want a shorter list.
			disclosure.setAttribute( 'aria-expanded', 'true' );
			link.after( disclosure );
			function alignSubmenu() {
				if ( mobile.matches ) {
					return;
				}
				item.classList.remove( 'oo-submenu-dismissed', 'oo-submenu-flip' );
				var bounds = submenu.getBoundingClientRect();
				item.classList.toggle( 'oo-submenu-flip', bounds.left < 0 || bounds.right > document.documentElement.clientWidth );
			}
			item.addEventListener( 'pointerenter', alignSubmenu );
			link.addEventListener( 'focus', alignSubmenu );
			item.addEventListener( 'keydown', function ( event ) {
				if ( event.key === 'Escape' && ! mobile.matches && getComputedStyle( submenu ).visibility === 'visible' ) {
					event.stopPropagation();
					link.focus();
					item.classList.add( 'oo-submenu-dismissed' );
				}
			} );
			disclosure.addEventListener( 'click', function () {
				disclosure.setAttribute( 'aria-expanded', disclosure.getAttribute( 'aria-expanded' ) === 'false' ? 'true' : 'false' );
			} );
		} );

		toggle.addEventListener( 'click', function () {
			dialog.append( nav );
			dialog.showModal();
			toggle.setAttribute( 'aria-expanded', 'true' );
		} );

		function closeMenu() {
			dialog.close();
			navSlot.before( nav );
			toggle.setAttribute( 'aria-expanded', 'false' );
		}

		dialog.querySelector( '.oo-header__close' ).addEventListener( 'click', closeMenu );
		dialog.addEventListener( 'cancel', function ( event ) {
			event.preventDefault();
			closeMenu();
		} );

		mobile.addEventListener( 'change', function () {
			if ( ! mobile.matches && dialog.open ) {
				closeMenu();
			}
		} );
	} );
}() );

/**
 * Pro features: a "Pro" tag, or a Pro feature's locked control (marked disabled-pro-version), opens a popup about
 * WPSyncSheets For Core Pro that names the feature clicked. Its "Buy Pro" button opens the pricing in a new tab, so the
 * settings page stays as it is.
 *
 * The click is caught before anything else on the page, so the locked control itself does nothing. Links inside a Pro
 * block (documentation) still work. Every text goes in through textContent. This file and iepap-core-pro-popup.css
 * stand alone: nothing else of this or another plugin is needed.
 *
 * @package import-export-posts-and-pages
 */
( function () {
	'use strict';

	var settings = window.iepapCoreProTag || {};
	var i18n = settings.i18n || {};
	if ( ! settings.url ) {
		return;
	}

	var SELECTOR = '.iepap-core-pro-tag, .disabled-pro-version';
	var popup = null;
	var lastFocus = null;

	function text( key, fallback ) {
		return i18n[ key ] || fallback;
	}

	function proTarget( target ) {
		if ( ! target || ! target.closest ) {
			return null;
		}
		var pro = target.closest( SELECTOR );
		if ( ! pro || ( popup && popup.contains( target ) ) ) {
			return null;
		}
		// A real link inside a Pro block (e.g. its documentation) keeps working.
		var link = target.closest( 'a[href]' );
		if ( link && pro.contains( link ) && ! link.closest( '.iepap-core-pro-tag' ) && /^https?:/i.test( link.getAttribute( 'href' ) ) ) {
			return null;
		}
		return pro;
	}

	// The visible text of an element, without its tooltips and Pro tags.
	function ownText( node ) {
		var name = '';
		node.childNodes.forEach( function walk( child ) {
			if ( 3 === child.nodeType ) {
				name += child.textContent;
			} else if ( 1 === child.nodeType && ! child.classList.contains( 'tooltip-text' ) && ! child.classList.contains( 'iepap-core-pro-tag' ) && 'SVG' !== child.nodeName.toUpperCase() ) {
				child.childNodes.forEach( walk );
			}
		} );
		return name.replace( /\s+/g, ' ' ).trim();
	}

	// The feature's name: what the feature says it is (data-iepap-core-pro-feature), else the heading of its settings
	// section, else the label the Pro tag sits on (a tab, a card). Looked up from the element clicked, so a click inside
	// a large locked block (the whole User Settings form) names the section it was in.
	function featureName( pro, from ) {
		var tagText = text( 'tag', 'Pro' );
		var start = from && from.closest && pro.contains( from ) ? from : pro;
		var named = start.closest( '[data-iepap-core-pro-feature]' );
		if ( named && named.getAttribute( 'data-iepap-core-pro-feature' ) ) {
			return named.getAttribute( 'data-iepap-core-pro-feature' );
		}
		var name = '';
		var holder = start.closest( '.generalSetting-section' ) || start.closest( '.default-post-sheet' ) || start.closest( '.google-api-setting-guide' );
		var heading = holder ? holder.querySelector( 'h4, h3, h1, .wootextfield' ) : null;
		// A sub-section without a heading of its own (Insert / Update / Delete) belongs to the section around it.
		while ( holder && ! heading && holder.parentElement ) {
			holder = holder.parentElement.closest( '.generalSetting-section' );
			heading = holder ? holder.querySelector( 'h4, h3, h1, .wootextfield' ) : null;
		}
		if ( heading ) {
			name = ownText( heading );
		}
		if ( ! name && pro.classList.contains( 'iepap-core-pro-tag' ) && pro.parentNode ) {
			name = ownText( pro.parentNode );
		}
		return name && name !== tagText ? name : '';
	}

	function el( tag, className, content ) {
		var node = document.createElement( tag );
		if ( className ) {
			node.className = className;
		}
		if ( content ) {
			node.textContent = content;
		}
		return node;
	}

	function svg( markup ) {
		var holder = document.createElement( 'span' );
		holder.setAttribute( 'aria-hidden', 'true' );
		holder.className = 'iepap-core-pro-popup__svg';
		// Static icons written here, never page or server text.
		holder.innerHTML = markup; // eslint-disable-line no-unsanitized/property
		return holder;
	}

	var ICON_CROWN = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none"><path d="M3 8l4.5 4L12 5l4.5 7L21 8l-2 11H5L3 8z" fill="currentColor"/></svg>';
	var ICON_CHECK = '<svg width="16" height="16" viewBox="0 0 20 20" fill="none"><circle cx="10" cy="10" r="10" fill="currentColor" opacity=".14"/><path d="M6 10.2l2.6 2.6L14 7.4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
	var ICON_CLOSE = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none"><path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>';
	var ICON_ARROW = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none"><path d="M7 17L17 7M9 7h8v8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';

	function build() {
		var overlay = el( 'div', 'iepap-core-pro-popup' );
		overlay.hidden = true;

		var dialog = el( 'div', 'iepap-core-pro-popup__dialog' );
		dialog.setAttribute( 'role', 'dialog' );
		dialog.setAttribute( 'aria-modal', 'true' );
		dialog.setAttribute( 'aria-labelledby', 'iepap-core-pro-popup-title' );
		dialog.setAttribute( 'aria-describedby', 'iepap-core-pro-popup-text' );

		var close = el( 'button', 'iepap-core-pro-popup__close' );
		close.type = 'button';
		close.setAttribute( 'aria-label', text( 'close', 'Close' ) );
		close.setAttribute( 'data-iepap-core-pro-close', '' );
		close.appendChild( svg( ICON_CLOSE ) );

		// The head: the sync symbol from the WPSyncSheets logo, and the Pro pill.
		var head = el( 'div', 'iepap-core-pro-popup__head' );
		var symbol = el( 'div', 'iepap-core-pro-popup__icon' );
		var symbolImg = el( 'img' );
		symbolImg.src = settings.symbol || '';
		symbolImg.alt = text( 'brand', 'WPSyncSheets' );
		symbol.appendChild( symbolImg );
		var pill = el( 'span', 'iepap-core-pro-popup__pill' );
		pill.appendChild( svg( ICON_CROWN ) );
		pill.appendChild( el( 'span', '', text( 'pill', 'PRO FEATURE' ) ) );
		head.appendChild( symbol );
		head.appendChild( pill );

		var title = el( 'h2', 'iepap-core-pro-popup__title' );
		title.id = 'iepap-core-pro-popup-title';
		var lead = el( 'p', 'iepap-core-pro-popup__text' );
		lead.id = 'iepap-core-pro-popup-text';

		var listTitle = el( 'p', 'iepap-core-pro-popup__list-title', text( 'listTitle', 'Also included in Pro:' ) );
		var list = el( 'ul', 'iepap-core-pro-popup__list' );
		( Array.isArray( i18n.features ) ? i18n.features : [] ).forEach( function ( feature ) {
			var item = el( 'li' );
			item.appendChild( svg( ICON_CHECK ) );
			item.appendChild( el( 'span', '', feature ) );
			list.appendChild( item );
		} );

		var actions = el( 'div', 'iepap-core-pro-popup__actions' );
		var later = el( 'button', 'iepap-core-pro-popup__button iepap-core-pro-popup__button--ghost', text( 'later', 'Maybe later' ) );
		later.type = 'button';
		later.setAttribute( 'data-iepap-core-pro-close', '' );
		var buy = el( 'a', 'iepap-core-pro-popup__button iepap-core-pro-popup__button--primary' );
		buy.href = settings.url;
		buy.target = '_blank';
		buy.rel = 'noopener noreferrer';
		buy.setAttribute( 'data-iepap-core-pro-buy', '' );
		buy.appendChild( el( 'span', '', text( 'buy', 'Buy Pro' ) ) );
		buy.appendChild( svg( ICON_ARROW ) );
		actions.appendChild( later );
		actions.appendChild( buy );

		var note = el( 'p', 'iepap-core-pro-popup__note', text( 'note', 'Opens the pricing in a new tab. Your settings here stay as they are.' ) );

		dialog.appendChild( close );
		dialog.appendChild( head );
		dialog.appendChild( title );
		dialog.appendChild( lead );
		dialog.appendChild( listTitle );
		dialog.appendChild( list );
		dialog.appendChild( actions );
		dialog.appendChild( note );
		overlay.appendChild( dialog );
		document.body.appendChild( overlay );

		overlay.addEventListener( 'click', function ( e ) {
			if ( e.target === overlay || ( e.target.closest && e.target.closest( '[data-iepap-core-pro-close]' ) ) ) {
				hide();
			} else if ( e.target.closest && e.target.closest( '[data-iepap-core-pro-buy]' ) ) {
				// The link itself opens the new tab; the popup goes.
				window.setTimeout( hide, 0 );
			}
		} );
		overlay.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key ) {
				e.preventDefault();
				hide();
			} else if ( 'Tab' === e.key ) {
				// Keep the focus inside the popup.
				var focusable = dialog.querySelectorAll( 'button, a[href]' );
				var first = focusable[ 0 ];
				var last = focusable[ focusable.length - 1 ];
				if ( e.shiftKey && document.activeElement === first ) {
					e.preventDefault();
					last.focus();
				} else if ( ! e.shiftKey && document.activeElement === last ) {
					e.preventDefault();
					first.focus();
				}
			}
		} );
		return overlay;
	}

	// The sentence under the title, with the plugin's name on one line and in blue.
	function lead( node, sentence ) {
		var at = sentence.indexOf( '%2$s' );
		node.textContent = '';
		if ( -1 === at ) {
			node.textContent = sentence;
			return;
		}
		node.appendChild( document.createTextNode( sentence.slice( 0, at ) ) );
		node.appendChild( el( 'strong', 'iepap-core-pro-popup__product', text( 'product', 'WPSyncSheets For Core Pro' ) ) );
		node.appendChild( document.createTextNode( sentence.slice( at + 4 ) ) );
	}

	function show( pro, from ) {
		if ( ! popup ) {
			popup = build();
		}
		var name = featureName( pro, from );
		popup.querySelector( '.iepap-core-pro-popup__title' ).textContent = name
			? text( 'titleNamed', 'Unlock %s with Pro' ).replace( '%s', name )
			: text( 'title', 'Unlock this feature with Pro' );
		lead(
			popup.querySelector( '.iepap-core-pro-popup__text' ),
			name
				? text( 'leadNamed', '%1$s is available in %2$s. Upgrade to use it, along with every other Pro feature.' ).replace( '%1$s', name )
				: text( 'lead', 'This feature is available in %2$s. Upgrade to use it, along with every other Pro feature.' )
		);
		lastFocus = document.activeElement;
		popup.hidden = false;
		document.documentElement.classList.add( 'iepap-core-pro-popup-open' );
		window.requestAnimationFrame( function () {
			popup.classList.add( 'is-open' );
			var buy = popup.querySelector( '[data-iepap-core-pro-buy]' );
			if ( buy ) {
				buy.focus();
			}
		} );
	}

	function hide() {
		if ( ! popup || popup.hidden ) {
			return;
		}
		popup.classList.remove( 'is-open' );
		popup.hidden = true;
		document.documentElement.classList.remove( 'iepap-core-pro-popup-open' );
		if ( lastFocus && lastFocus.focus ) {
			lastFocus.focus();
		}
	}

	function onPro( e ) {
		var pro = proTarget( e.target );
		if ( ! pro ) {
			return;
		}
		e.preventDefault();
		e.stopPropagation();
		if ( e.stopImmediatePropagation ) {
			e.stopImmediatePropagation();
		}
		show( pro, e.target );
	}

	// Capture phase: before the page's own handlers and before a label toggles its checkbox.
	document.addEventListener( 'click', onPro, true );
	document.addEventListener( 'keydown', function ( e ) {
		if ( ( 'Enter' === e.key || ' ' === e.key ) && e.target && e.target.classList && e.target.classList.contains( 'iepap-core-pro-tag' ) ) {
			onPro( e );
		}
	}, true );

	function mark() {
		var tags = document.querySelectorAll( '.iepap-core-pro-tag' );
		for ( var i = 0; i < tags.length; i++ ) {
			tags[ i ].setAttribute( 'role', 'button' );
			tags[ i ].setAttribute( 'tabindex', '0' );
			tags[ i ].setAttribute( 'aria-haspopup', 'dialog' );
			if ( ! tags[ i ].getAttribute( 'title' ) && i18n.hint ) {
				tags[ i ].setAttribute( 'title', i18n.hint );
			}
		}
	}
	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', mark );
	} else {
		mark();
	}
}() );

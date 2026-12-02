/* Campos SEO — abas, contadores, prévia do Google e seletor de imagem. */
( function () {
	'use strict';

	var data = window.cseoData || { siteName: '', homeUrl: '', i18n: {} };

	function init( root ) {
		initTabs( root );
		initCounters( root );
		initPreview( root );
		initMedia( root );
	}

	/* Abas: clique e setas do teclado (padrão ARIA de tabs). */
	function initTabs( root ) {
		var tabs = Array.prototype.slice.call( root.querySelectorAll( '[data-cseo-tab]' ) );
		root.classList.add( 'cseo--js' );

		function activate( tab, focus ) {
			tabs.forEach( function ( t ) {
				var selected = t === tab;
				t.setAttribute( 'aria-selected', selected ? 'true' : 'false' );
				t.tabIndex = selected ? 0 : -1;
				var panel = root.querySelector( '[data-cseo-panel="' + t.getAttribute( 'data-cseo-tab' ) + '"]' );
				if ( panel ) {
					panel.hidden = ! selected;
				}
			} );
			if ( focus ) {
				tab.focus();
			}
		}

		tabs.forEach( function ( tab, i ) {
			tab.addEventListener( 'click', function () {
				activate( tab, false );
			} );
			tab.addEventListener( 'keydown', function ( e ) {
				var next = null;
				if ( e.key === 'ArrowRight' ) {
					next = tabs[ ( i + 1 ) % tabs.length ];
				} else if ( e.key === 'ArrowLeft' ) {
					next = tabs[ ( i - 1 + tabs.length ) % tabs.length ];
				} else if ( e.key === 'Home' ) {
					next = tabs[ 0 ];
				} else if ( e.key === 'End' ) {
					next = tabs[ tabs.length - 1 ];
				}
				if ( next ) {
					e.preventDefault();
					activate( next, true );
				}
			} );
		} );

		if ( tabs.length ) {
			activate( tabs[ 0 ], false );
		}
	}

	/* Contadores de caracteres. */
	function initCounters( root ) {
		root.querySelectorAll( '[data-cseo-ideal]' ).forEach( function ( input ) {
			var suffix = input.getAttribute( 'data-cseo-field' );
			var ideal = parseInt( input.getAttribute( 'data-cseo-ideal' ), 10 );
			var counter = root.querySelector( '[data-cseo-counter="' + suffix + '"]' );
			if ( ! counter ) {
				return;
			}
			function update() {
				var len = input.value.length;
				counter.textContent = len + ' ' + data.i18n.chars + ' (' + data.i18n.ideal + ' ' + ideal + ')';
				counter.classList.toggle( 'is-over', len > ideal );
			}
			input.addEventListener( 'input', update );
			update();
		} );
	}

	/* Store do editor de blocos, ou null no editor clássico. */
	function blockEditor() {
		if ( ! document.body.classList.contains( 'block-editor-page' ) || ! window.wp || ! wp.data ) {
			return null;
		}
		return wp.data.select( 'core/editor' ) || null;
	}

	/* Título e link do post, no editor de blocos ou no clássico. */
	function postTitle() {
		var editor = blockEditor();
		if ( editor && editor.getEditedPostAttribute ) {
			return editor.getEditedPostAttribute( 'title' ) || '';
		}
		var field = document.getElementById( 'title' );
		return field ? field.value : '';
	}

	function postLink() {
		var editor = blockEditor();
		if ( editor && editor.getPermalink ) {
			return editor.getPermalink() || '';
		}
		var sample = document.getElementById( 'sample-permalink' );
		return sample ? sample.textContent.trim() : '';
	}

	/* Prévia do resultado no Google. */
	function initPreview( root ) {
		var titleEl = root.querySelector( '[data-cseo-preview="title"]' );
		var descEl = root.querySelector( '[data-cseo-preview="desc"]' );
		var urlEl = root.querySelector( '[data-cseo-preview="url"]' );
		var titleInput = root.querySelector( '[data-cseo-field="title"]' );
		var descInput = root.querySelector( '[data-cseo-field="metadesc"]' );
		if ( ! titleEl || ! descEl ) {
			return;
		}

		function vars( text ) {
			return text
				.replace( /%%title%%/g, postTitle() )
				.replace( /%%sitename%%/g, data.siteName )
				.replace( /%%sep%%/g, '-' )
				.replace( /%%[a-z0-9_]+%%/gi, '' )
				.replace( /\s+/g, ' ' )
				.trim();
		}

		function update() {
			var title = titleInput ? vars( titleInput.value ) : '';
			if ( ! title ) {
				title = postTitle();
				title = title ? title + ' - ' + data.siteName : data.siteName;
			}
			titleEl.textContent = title;
			descEl.textContent = descInput && descInput.value.trim() ? vars( descInput.value ) : '';
			var link = postLink();
			if ( link && urlEl ) {
				urlEl.textContent = link;
			}
		}

		[ titleInput, descInput, document.getElementById( 'title' ) ].forEach( function ( el ) {
			if ( el ) {
				el.addEventListener( 'input', update );
			}
		} );
		if ( blockEditor() && wp.data.subscribe ) {
			var last = '';
			wp.data.subscribe( function () {
				var key = postTitle() + '|' + postLink();
				if ( key !== last ) {
					last = key;
					update();
				}
			} );
		}
		update();
	}

	/* Seletor da biblioteca de mídia. */
	function initMedia( root ) {
		root.querySelectorAll( '[data-cseo-media]' ).forEach( function ( box ) {
			var urlInput = box.querySelector( '[data-cseo-media-url]' );
			var idInput = box.querySelector( '[data-cseo-media-id]' );
			var preview = box.querySelector( '[data-cseo-media-preview]' );
			var selectBtn = box.querySelector( '[data-cseo-media-select]' );
			var removeBtn = box.querySelector( '[data-cseo-media-remove]' );
			var frame = null;

			function render() {
				preview.innerHTML = '';
				if ( urlInput.value ) {
					var img = document.createElement( 'img' );
					img.src = urlInput.value;
					img.alt = '';
					preview.appendChild( img );
				}
				removeBtn.hidden = ! urlInput.value;
			}

			selectBtn.addEventListener( 'click', function () {
				if ( ! window.wp || ! wp.media ) {
					return;
				}
				if ( ! frame ) {
					frame = wp.media( {
						title: data.i18n.chooseImage,
						button: { text: data.i18n.useImage },
						library: { type: 'image' },
						multiple: false,
					} );
					frame.on( 'select', function () {
						var attachment = frame.state().get( 'selection' ).first().toJSON();
						urlInput.value = attachment.url;
						idInput.value = attachment.id;
						render();
					} );
				}
				frame.open();
			} );

			removeBtn.addEventListener( 'click', function () {
				urlInput.value = '';
				idInput.value = '';
				render();
				selectBtn.focus();
			} );

			urlInput.addEventListener( 'change', function () {
				idInput.value = '';
				render();
			} );
		} );
	}

	function boot() {
		document.querySelectorAll( '[data-cseo]' ).forEach( init );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
} )();

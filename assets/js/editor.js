/* Lz SEO Neo: editor analysis panel (classic + block editor). Author: HJL Studio - Lz */
( function ( $ ) {
	'use strict';
	if ( typeof arsEditor === 'undefined' ) {
		return;
	}
	var cfg = arsEditor;
	var i18n = cfg.i18n;
	var timer = null;
	var inflight = null;
	var $scores, $results, $status, $links;

	function builderContent( html ) {
		return /\[(et_pb_|vc_|fusion_|elementor|fl_builder|section|row|col|ux_|avada|bricks)[\s\]_]/i.test( html || '' );
	}

	function getEditorState() {
		var out = { content: null, title: '', slug: '' };
		if ( window.wp && wp.data && wp.data.select && wp.data.select( 'core/editor' ) && wp.data.select( 'core/editor' ).getEditedPostContent ) {
			var ed = wp.data.select( 'core/editor' );
			out.content = ed.getEditedPostContent();
			out.title = ed.getEditedPostAttribute( 'title' ) || '';
			out.slug = ed.getEditedPostAttribute( 'slug' ) || '';
		} else {
			var $c = $( '#content' );
			out.title = $( '#title' ).val() || '';
			out.slug = $( '#post_name' ).val() || '';
			if ( window.tinyMCE && tinyMCE.get( 'content' ) && ! tinyMCE.get( 'content' ).isHidden() ) {
				out.content = tinyMCE.get( 'content' ).getContent();
			} else if ( $c.length ) {
				out.content = $c.val();
			}
		}
		if ( builderContent( out.content ) ) {
			out.content = null; // Page builders: analyse the rendered page instead of raw shortcodes.
		}
		return out;
	}

	function seoTitle() {
		var t = $( '#ars-title' ).val();
		if ( ! t ) {
			return '';
		}
		var s = getEditorState();
		return t.replace( /%%title%%/g, s.title ).replace( /%%sitename%%/g, cfg.site ).replace( /%%sep%%/g, cfg.sep ).replace( /%%[a-z_]+%%/g, '' ).replace( /\s+/g, ' ' ).trim();
	}

	function updateSnippet() {
		var s = getEditorState();
		var title = seoTitle() || ( s.title ? s.title + ' ' + cfg.sep + ' ' + cfg.site : cfg.site );
		var desc = $( '#ars-desc' ).val() || '';
		$( '.ars-snippet-title' ).text( title );
		$( '.ars-snippet-desc' ).text( desc || '…' );
		$( '.ars-snippet-url' ).text( ( window.location.origin || '' ) + '/' + ( s.slug || '' ) );
	}

	function meter( $el ) {
		var $input = $( '#' + $el.data( 'for' ) );
		var len = ( $input.val() || '' ).length;
		var min = +$el.data( 'min' ), max = +$el.data( 'max' );
		var cls = len === 0 ? 'ars-na' : ( len < min ? 'ars-ok' : ( len <= max ? 'ars-good' : 'ars-bad' ) );
		$el.attr( 'class', 'ars-meter ' + cls ).text( len + ' / ' + max );
	}

	function band( n ) {
		return n === null || n === undefined ? 'na' : ( n >= 75 ? 'good' : ( n >= 50 ? 'ok' : 'bad' ) );
	}

	function renderScores( scores ) {
		var html = '';
		[ [ 'seo', i18n.seo ], [ 'readability', i18n.read ], [ 'aeo', i18n.aeo ] ].forEach( function ( p ) {
			var v = scores[ p[ 0 ] ];
			html += '<div class="ars-score"><span class="ars-badge ars-' + band( v ) + '">' + ( v === null || v === undefined ? '–' : v ) + '</span><span>' + p[ 1 ] + '</span></div>';
		} );
		$scores.html( html );
	}

	function esc( s ) {
		return $( '<div>' ).text( s == null ? '' : s ).html();
	}

	function renderResults( results ) {
		var groups = { seo: [], readability: [], aeo: [] };
		results.forEach( function ( r ) {
			if ( groups[ r.group ] ) {
				groups[ r.group ].push( r );
			}
		} );
		var titles = { seo: i18n.seo, readability: i18n.read, aeo: i18n.aeo };
		var order = { bad: 0, ok: 1, good: 2, na: 3 };
		var html = '';
		Object.keys( groups ).forEach( function ( g ) {
			if ( ! groups[ g ].length ) {
				return;
			}
			groups[ g ].sort( function ( a, b ) { return order[ a.status ] - order[ b.status ]; } );
			html += '<details class="ars-group"' + ( g === 'seo' ? ' open' : '' ) + '><summary>' + esc( titles[ g ] ) + '</summary><ul>';
			groups[ g ].forEach( function ( r ) {
				var ev = r.evidence ? '<span class="ars-ev ars-ev-' + esc( r.evidence ) + '" title="' + esc( i18n.evidence[ r.evidence ] || '' ) + '">' + esc( r.evidence ) + '</span>' : '';
				html += '<li class="ars-check ars-' + esc( r.status ) + '"><span class="ars-dot"></span><div><strong>' + esc( r.label ) + '</strong> ' + ev + '<br><span class="ars-msg">' + esc( r.message ) + '</span></div></li>';
			} );
			html += '</ul></details>';
		} );
		$results.html( html );
	}

	function analyze() {
		if ( inflight ) {
			inflight.abort();
		}
		var s = getEditorState();
		var body = {
			post_id: cfg.postId,
			title: s.title,
			slug: s.slug,
			focus_kw: $( '#ars-focus-kw' ).val() || '',
			desc: $( '#ars-desc' ).val() || '',
			seo_title: seoTitle(),
			noindex: $( 'input[name="ars_meta[noindex]"]' ).is( ':checked' ) ? 1 : 0
		};
		var pt = $( 'select[name="ars_meta[page_type]"]' ).val();
		if ( pt ) {
			body.profile = pt;
		}
		if ( s.content !== null ) {
			body.content = s.content;
		}
		$status.text( i18n.analyzing );
		inflight = $.ajax( {
			url: cfg.rest + 'analyze',
			method: 'POST',
			contentType: 'application/json',
			data: JSON.stringify( body ),
			beforeSend: function ( x ) { x.setRequestHeader( 'X-WP-Nonce', cfg.nonce ); }
		} ).done( function ( res ) {
			renderScores( res.scores );
			renderResults( res.results );
			var notes = {
				live: 'Source: rendered page (page builder / theme output). Save the page to refresh after builder changes.',
				fallback: 'Source: saved content with shortcodes stripped (the rendered page could not be read).',
				content: 'Source: editor content'
			};
			$status.text( notes[ res.render_mode ] || '' );
			if ( res.desc && ! $( '#ars-desc' ).val() ) {
				$( '#ars-desc' ).attr( 'placeholder', res.desc );
			}
		} ).fail( function ( x, st ) {
			if ( st !== 'abort' ) {
				$status.text( i18n.error );
			}
		} );
	}

	function loadLinks() {
		if ( ! cfg.postId ) {
			return;
		}
		$.ajax( {
			url: cfg.rest + 'links/' + cfg.postId,
			beforeSend: function ( x ) { x.setRequestHeader( 'X-WP-Nonce', cfg.nonce ); }
		} ).done( function ( res ) {
			var html = '<details class="ars-group"><summary>Internal links</summary>';
			html += '<p class="description">' + ( res.orphan ? 'No other published page links here yet.' : res.incoming + ' page(s) link here.' ) + '</p><ul>';
			( res.suggestions || [] ).forEach( function ( s ) {
				html += '<li><a href="' + esc( s.url ) + '" target="_blank" rel="noopener">' + esc( s.title ) + '</a> <span class="description">' + esc( s.type ) + '</span></li>';
			} );
			html += '</ul></details>';
			$links.html( html );
		} );
	}

	function schedule() {
		updateSnippet();
		$( '.ars-meter' ).each( function () { meter( $( this ) ); } );
		clearTimeout( timer );
		timer = setTimeout( analyze, 1500 );
	}

	$( function () {
		$scores = $( '#ars-scores' );
		$results = $( '#ars-results' );
		$status = $( '#ars-status' );
		$links = $( '#ars-links' );
		if ( ! $scores.length ) {
			return;
		}
		$( '#ars-reanalyze' ).on( 'click', analyze );
		$( '.ars-box' ).on( 'input change', 'input, textarea, select', schedule );
		$( '#title' ).on( 'input', schedule );
		if ( window.wp && wp.data && wp.data.subscribe && wp.data.select( 'core/editor' ) ) {
			var last = '';
			wp.data.subscribe( function () {
				var ed = wp.data.select( 'core/editor' );
				if ( ! ed || ! ed.getEditedPostContent ) {
					return;
				}
				var cur = ed.getEditedPostAttribute( 'title' ) + '|' + ed.getEditedPostContent().length + '|' + ed.getEditedPostAttribute( 'slug' );
				if ( cur !== last ) {
					last = cur;
					schedule();
				}
			} );
		}
		$( '#ars-suggest' ).on( 'click', function () {
			var data = $( '.ars-box' ).data( 'suggest' ) || {};
			var lang = /[À-ỹ]/.test( getEditorState().content || getEditorState().title ) ? 'vi' : 'en';
			var list = data[ lang ] || data.en || [];
			var $q = $( '#ars-questions' );
			var existing = ( $q.val() || '' ).split( '\n' ).map( function ( x ) { return x.trim(); } ).filter( Boolean );
			list.forEach( function ( q ) {
				if ( existing.indexOf( q ) === -1 ) {
					existing.push( q );
				}
			} );
			$q.val( existing.join( '\n' ) ).trigger( 'change' );
		} );
		updateSnippet();
		$( '.ars-meter' ).each( function () { meter( $( this ) ); } );
		setTimeout( analyze, 600 );
		loadLinks();
	} );
}( jQuery ) );

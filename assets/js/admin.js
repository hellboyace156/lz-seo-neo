/* Lz SEO Neo: admin screens. Author: HJL Studio - Lz */
( function ( $ ) {
	'use strict';
	if ( typeof arsAdmin === 'undefined' ) {
		return;
	}
	var cfg = arsAdmin;
	var t = cfg.i18n;

	function api( path, method, data ) {
		return $.ajax( {
			url: cfg.rest + path,
			method: method || 'GET',
			contentType: 'application/json',
			data: data ? JSON.stringify( data ) : undefined,
			beforeSend: function ( x ) { x.setRequestHeader( 'X-WP-Nonce', cfg.nonce ); }
		} );
	}
	function errMsg( x ) {
		return ( x && x.responseJSON && x.responseJSON.message ) ? x.responseJSON.message : t.error;
	}
	function esc( s ) {
		return $( '<div>' ).text( s == null ? '' : s ).html();
	}

	/* Tabs in the post meta box */
	$( document ).on( 'click', '.ars-tab', function () {
		var tab = $( this ).data( 'tab' );
		var $box = $( this ).closest( '.ars-box' );
		$box.find( '.ars-tab' ).removeClass( 'is-active' );
		$( this ).addClass( 'is-active' );
		$box.find( '.ars-pane' ).removeClass( 'is-active' ).filter( '[data-pane="' + tab + '"]' ).addClass( 'is-active' );
	} );

	/* Repeaters */
	$( document ).on( 'click', '.ars-repeater-add', function () {
		var $r = $( this ).closest( '.ars-repeater' );
		var i = parseInt( $r.attr( 'data-next' ), 10 ) || 0;
		var tpl = $r.find( '.ars-repeater-tpl' ).html().replace( /__i__/g, i );
		$r.attr( 'data-next', i + 1 );
		$( tpl ).insertBefore( $r.find( '.ars-repeater-tpl' ) );
	} );
	$( document ).on( 'click', '.ars-repeater-remove', function () {
		$( this ).closest( '.ars-repeater-row' ).remove();
	} );

	/* Media picker */
	$( document ).on( 'click', '.ars-media-pick', function ( e ) {
		e.preventDefault();
		var $wrap = $( this ).parent();
		if ( ! $wrap.find( '.ars-media-id' ).length ) {
			$wrap = $( this ).closest( 'td, p' );
		}
		var frame = wp.media( { title: 'Select image', multiple: false, library: { type: 'image' } } );
		frame.on( 'select', function () {
			var a = frame.state().get( 'selection' ).first().toJSON();
			$wrap.find( '.ars-media-id' ).val( a.id ).trigger( 'change' );
			var src = ( a.sizes && a.sizes.thumbnail ) ? a.sizes.thumbnail.url : a.url;
			$wrap.find( '.ars-media-preview' ).html( '<img src="' + esc( src ) + '" width="100" alt="">' );
		} );
		frame.open();
	} );
	$( document ).on( 'click', '.ars-media-clear', function () {
		var $wrap = $( this ).closest( 'td, p' );
		$wrap.find( '.ars-media-id' ).val( '' ).trigger( 'change' );
		$wrap.find( '.ars-media-preview' ).empty();
	} );

	/* Bulk editor */
	function counter( $el ) {
		var len = ( $el.val() || '' ).length;
		$el.siblings( '.ars-count' ).text( len ? len : '' );
	}
	$( '#ars-bulk' ).on( 'input', 'input[data-f], textarea[data-f]', function () {
		counter( $( this ) );
		$( this ).closest( 'tr' ).addClass( 'ars-dirty' );
	} ).on( 'change', 'input[type=checkbox]', function () {
		$( this ).closest( 'tr' ).addClass( 'ars-dirty' );
	} );
	$( '#ars-bulk input[data-f], #ars-bulk textarea[data-f]' ).each( function () { counter( $( this ) ); } );
	$( '#ars-bulk-save' ).on( 'click', function () {
		var rows = [];
		$( '#ars-bulk tr.ars-dirty' ).each( function () {
			var $tr = $( this );
			rows.push( {
				id: $tr.data( 'id' ),
				title: $tr.find( '[data-f="title"]' ).val(),
				desc: $tr.find( '[data-f="desc"]' ).val(),
				focus_kw: $tr.find( '[data-f="focus_kw"]' ).val(),
				noindex: $tr.find( '[data-f="noindex"]' ).is( ':checked' ) ? 1 : 0
			} );
		} );
		var $s = $( '#ars-bulk-status' );
		if ( ! rows.length ) {
			return;
		}
		$s.text( t.working );
		api( 'bulk', 'POST', { rows: rows } ).done( function ( res ) {
			$( '#ars-bulk tr.ars-dirty' ).removeClass( 'ars-dirty' );
			$s.text( t.saved + ' (' + ( res.saved || [] ).length + ')' );
		} ).fail( function ( x ) { $s.text( errMsg( x ) ); } );
	} );

	/* Redirects */
	$( '#ars-redirect-form' ).on( 'submit', function ( e ) {
		e.preventDefault();
		var d = {};
		$( this ).serializeArray().forEach( function ( f ) { d[ f.name ] = f.value; } );
		var $s = $( '#ars-redirect-status' ).text( t.working );
		api( 'redirects', 'POST', d ).done( function () { window.location.href = window.location.pathname + '?page=ars-redirects'; } )
			.fail( function ( x ) { $s.text( errMsg( x ) ); } );
	} );
	$( '#ars-redirects-table' ).on( 'click', '.ars-redirect-delete', function ( e ) {
		e.preventDefault();
		if ( ! window.confirm( t.confirm ) ) {
			return;
		}
		var $tr = $( this ).closest( 'tr' );
		api( 'redirects/' + $tr.data( 'id' ), 'DELETE' ).done( function () { $tr.remove(); } );
	} ).on( 'change', '.ars-redirect-toggle', function () {
		api( 'redirects/' + $( this ).closest( 'tr' ).data( 'id' ), 'POST', { enabled: $( this ).is( ':checked' ) ? 1 : 0 } );
	} );
	$( '#ars-404-table' ).on( 'click', '.ars-404-delete', function ( e ) {
		e.preventDefault();
		var $tr = $( this ).closest( 'tr' );
		api( '404/' + $tr.data( 'id' ), 'DELETE' ).done( function () { $tr.remove(); } );
	} );
	$( '#ars-404-clear' ).on( 'click', function () {
		if ( window.confirm( t.confirm ) ) {
			api( '404', 'DELETE' ).done( function () { window.location.reload(); } );
		}
	} );

	/* Import */
	$( '.ars-import' ).on( 'click', function () {
		var src = $( this ).data( 'source' );
		var $s = $( '#ars-import-status' ).text( t.working );
		$( '.ars-import' ).prop( 'disabled', true );
		api( 'import/' + src, 'POST', { overwrite: $( '#ars-import-overwrite' ).is( ':checked' ) ? 1 : 0 } ).done( function ( r ) {
			$s.text( t.done + ': ' + r.posts + ' posts, ' + r.terms + ' terms, ' + r.redirects + ' redirects, ' + r.titles + ' title templates.' );
		} ).fail( function ( x ) { $s.text( errMsg( x ) ); } ).always( function () { $( '.ars-import' ).prop( 'disabled', false ); } );
	} );

	/* llms.txt preview */
	$( '#ars-llms-preview' ).on( 'click', function () {
		var $o = $( '#ars-llms-out' ).prop( 'hidden', false ).text( t.working );
		api( 'llms/preview' ).done( function ( r ) { $o.text( r.text + '\n\n— ' + r.bytes + ' bytes' ); } ).fail( function ( x ) { $o.text( errMsg( x ) ); } );
	} );

	/* Head Doctor */
	$( document ).on( 'click', '#ars-doctor-run', function () {
		var $b = $( this ).prop( 'disabled', true );
		$( '#ars-doctor-status' ).text( t.working || '...' );
		api( 'doctor', 'POST', {} ).done( function ( r ) {
			var html = '';
			$.each( r.reports || {}, function ( label, rep ) {
				html += '<h3>' + esc( label ) + ' <small><a href="' + esc( rep.url ) + '" target="_blank" rel="noopener">' + esc( rep.url ) + '</a></small></h3>';
				if ( rep.error ) {
					html += '<p class="ars-bad">' + esc( rep.error ) + '</p>';
					return;
				}
				if ( ! rep.issues.length ) {
					html += '<p class="ars-good">OK</p>';
				}
				html += '<ul>';
				$.each( rep.issues, function ( i, is ) {
					html += '<li><strong>' + esc( is.level.toUpperCase() ) + '</strong>: ' + esc( is.message ) + '</li>';
				} );
				html += '</ul>';
			} );
			$( '#ars-doctor-out' ).html( html );
			$( '#ars-doctor-status' ).text( '' );
		} ).fail( function ( x ) {
			$( '#ars-doctor-status' ).text( errMsg( x ) );
		} ).always( function () { $b.prop( 'disabled', false ); } );
	} );

	/* Site audit */
	var auditStop = false;
	function badge( n ) {
		var b = n === null || n === undefined ? 'na' : ( n >= 75 ? 'good' : ( n >= 50 ? 'ok' : 'bad' ) );
		return '<span class="ars-badge ars-' + b + '">' + ( n === null || n === undefined ? '–' : n ) + '</span>';
	}
	function auditBatch( types, offset, rowsOut ) {
		if ( auditStop ) {
			$( '#ars-audit-status' ).text( t.done );
			$( '#ars-audit-start' ).prop( 'disabled', false );
			$( '#ars-audit-stop' ).prop( 'disabled', true );
			return;
		}
		api( 'audit', 'POST', { post_types: types, offset: offset, limit: 10 } ).done( function ( r ) {
			rowsOut = rowsOut.concat( r.rows );
			var html = '';
			rowsOut.slice().sort( function ( a, b ) { return ( a.scores.seo || 0 ) - ( b.scores.seo || 0 ); } ).forEach( function ( x ) {
				html += '<tr><td><a href="' + esc( x.url ) + '">' + esc( x.title ) + '</a></td><td>' + esc( x.type ) + '</td><td>' + badge( x.scores.seo ) + '</td><td>' + badge( x.scores.readability ) + '</td><td>' + badge( x.scores.aeo ) + '</td><td>' + x.issues + '</td></tr>';
			} );
			$( '#ars-audit-table tbody' ).html( html );
			var done = r.next === null ? r.total : r.next;
			$( '#ars-audit-bar' ).css( 'width', ( r.total ? Math.round( 100 * done / r.total ) : 100 ) + '%' );
			$( '#ars-audit-status' ).text( done + ' / ' + r.total );
			if ( r.next === null ) {
				auditStop = true;
			}
			auditBatch( types, r.next === null ? offset : r.next, rowsOut );
		} ).fail( function ( x ) {
			$( '#ars-audit-status' ).text( errMsg( x ) );
			$( '#ars-audit-start' ).prop( 'disabled', false );
		} );
	}
	$( '#ars-audit-start' ).on( 'click', function () {
		var types = $( '#ars-audit-types input:checked' ).map( function () { return this.value; } ).get();
		if ( ! types.length ) {
			return;
		}
		auditStop = false;
		$( this ).prop( 'disabled', true );
		$( '#ars-audit-stop' ).prop( 'disabled', false );
		$( '#ars-audit-bar' ).css( 'width', '0' );
		auditBatch( types, 0, [] );
	} );
	$( '#ars-audit-stop' ).on( 'click', function () { auditStop = true; } );
}( jQuery ) );

<?php
namespace HJL\AnswerReadySEO\Redirects;

use HJL\AnswerReadySEO\Core\Installer;

defined( 'ABSPATH' ) || exit;

/**
 * CRUD on the redirects table + compiled map for fast front-end matching.
 */
class RedirectRepository {

	const MAP_OPTION = 'ars_redirect_map';

	public static function table() {
		return Installer::table( 'redirects' );
	}

	/**
	 * Create or update (by source + match type). Returns id or 0.
	 */
	public static function save( $source, $target, $status = 301, $match_type = 'exact', $origin = 'manual', $note = '' ) {
		global $wpdb;
		$match_type = in_array( $match_type, array( 'exact', 'prefix', 'regex' ), true ) ? $match_type : 'exact';
		$status     = Matcher::valid_status( $status ) ? (int) $status : 301;
		$source     = 'regex' === $match_type ? trim( (string) $source ) : Matcher::normalize( $source );
		if ( '' === $source || strlen( $source ) > 255 ) {
			return 0;
		}
		if ( 'regex' === $match_type && null === Matcher::compile_regex( $source ) ) {
			return 0;
		}
		$target = in_array( $status, array( 410, 451 ), true ) ? '' : trim( (string) $target );
		if ( '' !== $target && ! preg_match( '~^https?://~i', $target ) ) {
			$target = '/' . ltrim( $target, '/' );
		}
		$target = '' === $target ? '' : esc_url_raw( $target );
		if ( '' === $target && ! in_array( $status, array( 410, 451 ), true ) ) {
			return 0;
		}
		$now  = current_time( 'mysql', true );
		$hash = md5( $source );
		$t    = self::table();
		$id   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t} WHERE source_hash = %s AND match_type = %s", $hash, $match_type ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$data = array(
			'source'      => $source,
			'source_hash' => $hash,
			'match_type'  => $match_type,
			'target'      => $target,
			'status'      => $status,
			'enabled'     => 1,
			'origin'      => substr( sanitize_key( $origin ), 0, 20 ),
			'note'        => substr( sanitize_text_field( $note ), 0, 255 ),
			'updated_at'  => $now,
		);
		if ( $id ) {
			$wpdb->update( $t, $data, array( 'id' => $id ) );
		} else {
			$data['created_at'] = $now;
			$wpdb->insert( $t, $data );
			$id = (int) $wpdb->insert_id;
		}
		self::invalidate();
		return $id;
	}

	public static function delete( $id ) {
		global $wpdb;
		$wpdb->delete( self::table(), array( 'id' => (int) $id ), array( '%d' ) );
		self::invalidate();
	}

	public static function toggle( $id, $enabled ) {
		global $wpdb;
		$wpdb->update( self::table(), array( 'enabled' => $enabled ? 1 : 0 ), array( 'id' => (int) $id ) );
		self::invalidate();
	}

	/**
	 * Remove redirects whose source equals this path (avoid loops when a URL becomes live again).
	 */
	public static function delete_source( $path ) {
		global $wpdb;
		$wpdb->delete( self::table(), array( 'source_hash' => md5( Matcher::normalize( $path ) ), 'match_type' => 'exact' ) );
		self::invalidate();
	}

	public static function list_rows( $args = array() ) {
		global $wpdb;
		$t      = self::table();
		$limit  = isset( $args['per_page'] ) ? max( 1, (int) $args['per_page'] ) : 50;
		$offset = isset( $args['offset'] ) ? max( 0, (int) $args['offset'] ) : 0;
		$where  = '1=1';
		$params = array();
		if ( ! empty( $args['search'] ) ) {
			$like     = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$where   .= ' AND (source LIKE %s OR target LIKE %s)';
			$params[] = $like;
			$params[] = $like;
		}
		$params[] = $limit;
		$params[] = $offset;
		$sql      = "SELECT * FROM {$t} WHERE {$where} ORDER BY id DESC LIMIT %d OFFSET %d"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $wpdb->get_results( $wpdb->prepare( $sql, $params ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	public static function count( $search = '' ) {
		global $wpdb;
		$t = self::table();
		if ( '' !== $search ) {
			$like = '%' . $wpdb->esc_like( $search ) . '%';
			return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t} WHERE source LIKE %s OR target LIKE %s", $like, $like ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	public static function all_rows() {
		global $wpdb;
		$t = self::table();
		return $wpdb->get_results( "SELECT * FROM {$t} ORDER BY id ASC LIMIT 10000", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Compiled map: exact => [hash => [id,target,status]], rules => prefix + regex rules.
	 */
	public static function map() {
		$map = get_option( self::MAP_OPTION, null );
		if ( is_array( $map ) && isset( $map['exact'] ) ) {
			return $map;
		}
		global $wpdb;
		$t    = self::table();
		$rows = $wpdb->get_results( "SELECT id, source, source_hash, match_type, target, status FROM {$t} WHERE enabled = 1 ORDER BY id ASC LIMIT 5000", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$map  = array( 'exact' => array(), 'prefix' => array(), 'regex' => array() );
		$regex_count = 0;
		foreach ( (array) $rows as $r ) {
			if ( 'exact' === $r['match_type'] ) {
				$map['exact'][ $r['source_hash'] ] = array( 'id' => (int) $r['id'], 'target' => $r['target'], 'status' => (int) $r['status'] );
			} elseif ( 'prefix' === $r['match_type'] ) {
				$map['prefix'][] = array( 'id' => (int) $r['id'], 'source' => $r['source'], 'match_type' => 'prefix', 'target' => $r['target'], 'status' => (int) $r['status'] );
			} elseif ( $regex_count < 200 ) {
				++$regex_count;
				$map['regex'][] = array( 'id' => (int) $r['id'], 'source' => $r['source'], 'match_type' => 'regex', 'target' => $r['target'], 'status' => (int) $r['status'] );
			}
		}
		update_option( self::MAP_OPTION, $map, count( $rows ) < 150 ? 'yes' : 'no' );
		return $map;
	}

	public static function invalidate() {
		delete_option( self::MAP_OPTION );
	}

	public static function hit( $id ) {
		global $wpdb;
		$t = self::table();
		$wpdb->query( $wpdb->prepare( "UPDATE {$t} SET hits = hits + 1, last_hit = %s WHERE id = %d", current_time( 'mysql', true ), (int) $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * CSV export (source,target,status,match_type,note).
	 */
	public static function to_csv() {
		$out = fopen( 'php://temp', 'r+' );
		fputcsv( $out, array( 'source', 'target', 'status', 'match_type', 'note' ) );
		foreach ( self::all_rows() as $r ) {
			fputcsv( $out, array( self::csv_safe( $r['source'] ), self::csv_safe( $r['target'] ), $r['status'], $r['match_type'], self::csv_safe( (string) $r['note'] ) ) );
		}
		rewind( $out );
		$csv = stream_get_contents( $out );
		fclose( $out );
		return $csv;
	}

	/**
	 * Guard against spreadsheet formula injection.
	 */
	public static function csv_safe( $v ) {
		$v = (string) $v;
		return ( '' !== $v && in_array( $v[0], array( '=', '+', '-', '@' ), true ) && ! preg_match( '/^-?\d/', $v ) && '/' !== $v[0] ) ? "'" . $v : $v;
	}

	/**
	 * Import CSV text. Returns [added, skipped].
	 */
	public static function import_csv( $csv ) {
		$added   = 0;
		$skipped = 0;
		$lines   = preg_split( '/\r\n|\r|\n/', (string) $csv );
		foreach ( $lines as $i => $line ) {
			if ( '' === trim( $line ) ) {
				continue;
			}
			$row = str_getcsv( $line );
			if ( 0 === $i && isset( $row[0] ) && 'source' === strtolower( trim( $row[0] ) ) ) {
				continue;
			}
			$source = isset( $row[0] ) ? ltrim( trim( $row[0] ), "'" ) : '';
			$target = isset( $row[1] ) ? ltrim( trim( $row[1] ), "'" ) : '';
			$status = isset( $row[2] ) ? (int) $row[2] : 301;
			$type   = isset( $row[3] ) ? strtolower( trim( $row[3] ) ) : 'exact';
			$note   = isset( $row[4] ) ? $row[4] : '';
			if ( self::save( $source, $target, $status ? $status : 301, $type, 'import', $note ) ) {
				++$added;
			} else {
				++$skipped;
			}
		}
		return array( $added, $skipped );
	}
}

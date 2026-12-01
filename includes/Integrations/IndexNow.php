<?php
namespace HJL\AnswerReadySEO\Integrations;

use HJL\AnswerReadySEO\Core\Options;

defined( 'ABSPATH' ) || exit;

/**
 * IndexNow: pings Bing, Yandex, Naver, Seznam etc. when published content changes.
 * (Google does not use IndexNow.)
 */
class IndexNow {

	const ENDPOINT = 'https://api.indexnow.org/indexnow';

	public static function init() {
		add_action( 'transition_post_status', array( __CLASS__, 'on_transition' ), 20, 3 );
		add_action( 'ars_indexnow_flush', array( __CLASS__, 'flush' ) );
	}

	public static function enabled() {
		return (bool) Options::get( 'indexnow.enabled' ) && '' !== (string) Options::get( 'indexnow.key' ) && ! self::is_local();
	}

	private static function is_local() {
		$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		return (bool) preg_match( '/(^localhost$|\.local$|\.test$|\.localhost$|^127\.|^10\.|^192\.168\.)/', $host );
	}

	/**
	 * Generate a valid key (8-128 chars, a-z A-Z 0-9 -).
	 */
	public static function generate_key() {
		return strtolower( wp_generate_password( 32, false, false ) );
	}

	public static function valid_key( $key ) {
		return (bool) preg_match( '/^[a-zA-Z0-9\-]{8,128}$/', (string) $key );
	}

	public static function on_transition( $new, $old, $post ) {
		if ( ! self::enabled() || wp_is_post_revision( $post ) || wp_is_post_autosave( $post ) ) {
			return;
		}
		if ( 'publish' !== $new && 'publish' !== $old ) {
			return;
		}
		$pto = get_post_type_object( $post->post_type );
		if ( ! $pto || ! $pto->public || '1' === (string) get_post_meta( $post->ID, '_ars_noindex', true ) ) {
			return;
		}
		$url = get_permalink( $post );
		if ( ! $url ) {
			return;
		}
		$queue   = (array) get_option( 'ars_indexnow_queue', array() );
		$queue[] = $url;
		update_option( 'ars_indexnow_queue', array_slice( array_values( array_unique( $queue ) ), -100 ), false );
		if ( ! wp_next_scheduled( 'ars_indexnow_flush' ) ) {
			wp_schedule_single_event( time() + 60, 'ars_indexnow_flush' );
		}
	}

	public static function flush() {
		if ( ! self::enabled() ) {
			return;
		}
		$queue = array_values( array_filter( (array) get_option( 'ars_indexnow_queue', array() ) ) );
		if ( ! $queue ) {
			return;
		}
		delete_option( 'ars_indexnow_queue' );
		$key  = (string) Options::get( 'indexnow.key' );
		$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		$res  = wp_remote_post(
			self::ENDPOINT,
			array(
				'timeout' => 10,
				'headers' => array( 'Content-Type' => 'application/json; charset=utf-8' ),
				'body'    => wp_json_encode(
					array(
						'host'        => $host,
						'key'         => $key,
						'keyLocation' => home_url( '/' . $key . '.txt' ),
						'urlList'     => $queue,
					)
				),
			)
		);
		$code = is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res );
		update_option( 'ars_indexnow_last', array( 'time' => time(), 'code' => $code, 'count' => count( $queue ) ), false );
	}

	public static function last() {
		return (array) get_option( 'ars_indexnow_last', array() );
	}
}

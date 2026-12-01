<?php
namespace HJL\AnswerReadySEO\Frontend;

use HJL\AnswerReadySEO\Aeo\AiCrawlers;
use HJL\AnswerReadySEO\Core\Options;

defined( 'ABSPATH' ) || exit;

/**
 * Virtual robots.txt (robots_txt filter only: never writes files).
 */
class RobotsTxt {

	public static function init() {
		add_filter( 'robots_txt', array( __CLASS__, 'filter' ), 99, 2 );
	}

	public static function filter( $output, $public ) {
		if ( ! $public ) {
			return $output;
		}
		$opts   = Options::get( 'aeo' );
		$policy = AiCrawlers::policy( $opts['bot_preset'], (array) $opts['bot_overrides'] );
		$sitemap = '';
		if ( \HJL\AnswerReadySEO\Core\Compat::owns( 'sitemap' ) && Options::get( 'sitemap.enabled' ) ) {
			$sitemap = home_url( '/sitemap_index.xml' );
		}
		return self::build( (string) $output, (string) Options::get( 'robots_txt.custom' ), $policy, AiCrawlers::registry(), $sitemap );
	}

	/**
	 * PURE: assemble the final robots.txt.
	 *
	 * @param string $core    Core output.
	 * @param string $custom  User rules.
	 * @param array  $policy  id => allow|disallow|default.
	 * @param array  $reg     Registry.
	 * @param string $sitemap Sitemap URL or ''.
	 * @return string
	 */
	public static function build( $core, $custom, array $policy, array $reg, $sitemap = '' ) {
		$out = rtrim( $core ) . "\n";
		if ( '' !== trim( $custom ) ) {
			$out .= "\n# Custom rules\n" . trim( self::strip_ctrl( $custom ) ) . "\n";
		}
		$ai = self::ai_block( $policy, $reg );
		if ( '' !== $ai ) {
			$out .= "\n" . $ai;
		}
		if ( '' !== $sitemap && false === stripos( $out, "\nSitemap: " . $sitemap ) ) {
			$out .= "\nSitemap: " . $sitemap . "\n";
		}
		return $out;
	}

	/**
	 * Group rules for AI crawlers that have an explicit allow/disallow.
	 */
	public static function ai_block( array $policy, array $reg ) {
		$dis = array();
		$all = array();
		foreach ( $policy as $id => $p ) {
			if ( ! isset( $reg[ $id ] ) ) {
				continue;
			}
			if ( 'disallow' === $p ) {
				$dis[] = $reg[ $id ]['token'];
			} elseif ( 'allow' === $p ) {
				$all[] = $reg[ $id ]['token'];
			}
		}
		$out = '';
		if ( $dis ) {
			$out .= "# AI crawlers blocked by Lz SEO Neo\n";
			foreach ( $dis as $tok ) {
				$out .= 'User-agent: ' . $tok . "\n";
			}
			$out .= "Disallow: /\n";
		}
		if ( $all ) {
			$out .= ( $out ? "\n" : '' ) . "# AI crawlers explicitly allowed\n";
			foreach ( $all as $tok ) {
				$out .= 'User-agent: ' . $tok . "\n";
			}
			$out .= "Allow: /\n";
		}
		return $out;
	}

	private static function strip_ctrl( $s ) {
		return preg_replace( '/[^\P{C}\n\t]+/u', '', str_replace( "\r", '', $s ) );
	}
}

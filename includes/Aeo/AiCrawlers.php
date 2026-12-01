<?php
namespace HJL\AnswerReadySEO\Aeo;

defined( 'ABSPATH' ) || exit;

/**
 * Registry of AI crawlers and robots.txt presets.
 *
 * Tokens come from each vendor's public documentation as known at build time; verify before
 * relying on them (see the "confidence" column). robots.txt is advisory: it cannot force a crawler
 * to comply, and user-initiated fetchers may not honour it.
 *
 * purpose: training | search | user | other
 * loggable: false when the token is only a robots.txt control token (no distinct user-agent in requests)
 */
class AiCrawlers {

	/**
	 * @return array[] id => [ label, operator, purpose, token, loggable, confidence, note ]
	 */
	public static function registry() {
		$list = array(
			'GPTBot'               => array( 'GPTBot', 'OpenAI', 'training', 'GPTBot', true, 'high', '' ),
			'OAI-SearchBot'        => array( 'OAI-SearchBot', 'OpenAI', 'search', 'OAI-SearchBot', true, 'high', 'ChatGPT search index' ),
			'ChatGPT-User'         => array( 'ChatGPT-User', 'OpenAI', 'user', 'ChatGPT-User', true, 'high', 'User-initiated fetch; robots.txt may not apply' ),
			'ClaudeBot'            => array( 'ClaudeBot', 'Anthropic', 'training', 'ClaudeBot', true, 'high', '' ),
			'Claude-SearchBot'     => array( 'Claude-SearchBot', 'Anthropic', 'search', 'Claude-SearchBot', true, 'medium', 'Search index' ),
			'Claude-User'          => array( 'Claude-User', 'Anthropic', 'user', 'Claude-User', true, 'medium', 'User-initiated fetch' ),
			'anthropic-ai'         => array( 'anthropic-ai', 'Anthropic', 'training', 'anthropic-ai', false, 'low', 'Legacy token, kept for robots.txt only' ),
			'PerplexityBot'        => array( 'PerplexityBot', 'Perplexity', 'search', 'PerplexityBot', true, 'high', '' ),
			'Perplexity-User'      => array( 'Perplexity-User', 'Perplexity', 'user', 'Perplexity-User', true, 'medium', 'Reported not to honour robots.txt' ),
			'Google-Extended'      => array( 'Google-Extended', 'Google', 'training', 'Google-Extended', false, 'high', 'Controls Gemini training/grounding use. Does NOT affect Google Search or AI Overviews.' ),
			'GoogleOther'          => array( 'GoogleOther', 'Google', 'other', 'GoogleOther', true, 'medium', '' ),
			'Google-CloudVertexBot' => array( 'Google-CloudVertexBot', 'Google', 'other', 'Google-CloudVertexBot', true, 'medium', '' ),
			'Applebot-Extended'    => array( 'Applebot-Extended', 'Apple', 'training', 'Applebot-Extended', false, 'high', 'Training opt-out token only' ),
			'Applebot'             => array( 'Applebot', 'Apple', 'search', 'Applebot', true, 'high', 'Siri / Spotlight search' ),
			'CCBot'                => array( 'CCBot', 'Common Crawl', 'training', 'CCBot', true, 'high', 'Dataset widely used for training' ),
			'Bytespider'           => array( 'Bytespider', 'ByteDance', 'training', 'Bytespider', true, 'medium', 'Reported to ignore robots.txt' ),
			'Amazonbot'            => array( 'Amazonbot', 'Amazon', 'other', 'Amazonbot', true, 'high', '' ),
			'meta-externalagent'   => array( 'Meta-ExternalAgent', 'Meta', 'training', 'meta-externalagent', true, 'medium', '' ),
			'meta-externalfetcher' => array( 'Meta-ExternalFetcher', 'Meta', 'user', 'meta-externalfetcher', true, 'medium', '' ),
			'DuckAssistBot'        => array( 'DuckAssistBot', 'DuckDuckGo', 'search', 'DuckAssistBot', true, 'medium', '' ),
			'MistralAI-User'       => array( 'MistralAI-User', 'Mistral', 'user', 'MistralAI-User', true, 'low', '' ),
			'cohere-ai'            => array( 'cohere-ai', 'Cohere', 'training', 'cohere-ai', true, 'low', '' ),
			'YouBot'               => array( 'YouBot', 'You.com', 'search', 'YouBot', true, 'low', '' ),
			'Diffbot'              => array( 'Diffbot', 'Diffbot', 'training', 'Diffbot', true, 'medium', '' ),
			'PetalBot'             => array( 'PetalBot', 'Huawei', 'search', 'PetalBot', true, 'low', '' ),
		);
		$out = array();
		foreach ( $list as $id => $r ) {
			$out[ $id ] = array(
				'label'      => $r[0],
				'operator'   => $r[1],
				'purpose'    => $r[2],
				'token'      => $r[3],
				'loggable'   => $r[4],
				'confidence' => $r[5],
				'note'       => $r[6],
			);
		}
		return apply_filters( 'ars_ai_crawlers', $out );
	}

	/**
	 * Bots whose training use a "block training" preset disallows.
	 */
	public static function training_ids( ?array $reg = null ) {
		$reg = null === $reg ? self::registry() : $reg;
		$ids = array();
		foreach ( $reg as $id => $r ) {
			if ( 'training' === $r['purpose'] ) {
				$ids[] = $id;
			}
		}
		return $ids;
	}

	/**
	 * Resolve final per-bot policy: id => 'allow' | 'disallow' | 'default'.
	 *
	 * @param string $preset    allow_all | allow_answer | block_all.
	 * @param array  $overrides id => allow|disallow (anything else = inherit).
	 * @param array  $reg       Registry.
	 * @return array
	 */
	public static function policy( $preset, array $overrides, ?array $reg = null ) {
		$reg = null === $reg ? self::registry() : $reg;
		$out = array();
		foreach ( $reg as $id => $r ) {
			$base = 'default';
			if ( 'block_all' === $preset ) {
				$base = 'disallow';
			} elseif ( 'allow_answer' === $preset && 'training' === $r['purpose'] ) {
				$base = 'disallow';
			}
			// Apple's search bot is never blocked by presets.
			if ( 'Applebot' === $id ) {
				$base = 'default';
			}
			if ( isset( $overrides[ $id ] ) && in_array( $overrides[ $id ], array( 'allow', 'disallow' ), true ) ) {
				$base = $overrides[ $id ];
			}
			$out[ $id ] = $base;
		}
		return $out;
	}

	/**
	 * Match a request User-Agent to a registry id (lowercased contains-match). Null for none.
	 */
	public static function match_ua( $ua, ?array $reg = null ) {
		$ua = strtolower( (string) $ua );
		if ( '' === $ua || ! preg_match( '/bot|agent|user|crawl|spider|fetch|search|extended|ai/', $ua ) ) {
			return null;
		}
		$reg = null === $reg ? self::registry() : $reg;
		// Longest token first so "Applebot-Extended" wins over "Applebot", "Google-CloudVertexBot" over "GoogleOther" etc.
		$tokens = array();
		foreach ( $reg as $id => $r ) {
			if ( $r['loggable'] ) {
				$tokens[ $id ] = strtolower( $r['token'] );
			}
		}
		uasort(
			$tokens,
			static function ( $a, $b ) {
				return strlen( $b ) - strlen( $a );
			}
		);
		foreach ( $tokens as $id => $tok ) {
			if ( false !== strpos( $ua, $tok ) ) {
				return $id;
			}
		}
		return null;
	}

	/**
	 * Search-type bots that are disallowed under the current policy (for AEO eligibility).
	 *
	 * @return string[] labels
	 */
	public static function blocked_search_bots( array $policy, ?array $reg = null ) {
		$reg = null === $reg ? self::registry() : $reg;
		$out = array();
		foreach ( array( 'OAI-SearchBot', 'Claude-SearchBot', 'PerplexityBot' ) as $id ) {
			if ( isset( $policy[ $id ], $reg[ $id ] ) && 'disallow' === $policy[ $id ] ) {
				$out[] = $reg[ $id ]['label'];
			}
		}
		return $out;
	}
}

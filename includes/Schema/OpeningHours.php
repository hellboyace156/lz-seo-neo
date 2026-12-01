<?php
namespace HJL\AnswerReadySEO\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * PURE: opening hours arrays -> schema.org OpeningHoursSpecification.
 */
class OpeningHours {

	const DAYS = array(
		'mon' => 'Monday',
		'tue' => 'Tuesday',
		'wed' => 'Wednesday',
		'thu' => 'Thursday',
		'fri' => 'Friday',
		'sat' => 'Saturday',
		'sun' => 'Sunday',
	);

	/**
	 * @param array $hours day => list of [opens, closes] (supports two or more ranges per day).
	 * @return array[]
	 */
	public static function build( array $hours ) {
		$by_range = array();
		foreach ( self::DAYS as $key => $name ) {
			if ( empty( $hours[ $key ] ) || ! is_array( $hours[ $key ] ) ) {
				continue;
			}
			foreach ( $hours[ $key ] as $range ) {
				$o = isset( $range['opens'] ) ? self::time( $range['opens'] ) : '';
				$c = isset( $range['closes'] ) ? self::time( $range['closes'] ) : '';
				if ( '' === $o || '' === $c ) {
					continue;
				}
				$by_range[ $o . '|' . $c ][] = $name;
			}
		}
		$out = array();
		foreach ( $by_range as $k => $days ) {
			list( $o, $c ) = explode( '|', $k );
			$out[]         = array(
				'@type'     => 'OpeningHoursSpecification',
				'dayOfWeek' => array_values( array_unique( $days ) ),
				'opens'     => $o,
				'closes'    => $c,
			);
		}
		usort(
			$out,
			static function ( $a, $b ) {
				return strcmp( $a['dayOfWeek'][0] . $a['opens'], $b['dayOfWeek'][0] . $b['opens'] );
			}
		);
		return $out;
	}

	/**
	 * Special / holiday hours.
	 *
	 * @param array $rows list of [date_from, date_to, closed, opens, closes].
	 * @return array[]
	 */
	public static function special( array $rows ) {
		$out = array();
		foreach ( $rows as $row ) {
			$from = isset( $row['date_from'] ) ? self::date( $row['date_from'] ) : '';
			if ( '' === $from ) {
				continue;
			}
			$to   = isset( $row['date_to'] ) ? self::date( $row['date_to'] ) : '';
			$spec = array(
				'@type'        => 'OpeningHoursSpecification',
				'validFrom'    => $from,
				'validThrough' => '' !== $to ? $to : $from,
			);
			if ( ! empty( $row['closed'] ) ) {
				$spec['opens']  = '00:00';
				$spec['closes'] = '00:00';
			} else {
				$o = isset( $row['opens'] ) ? self::time( $row['opens'] ) : '';
				$c = isset( $row['closes'] ) ? self::time( $row['closes'] ) : '';
				if ( '' === $o || '' === $c ) {
					continue;
				}
				$spec['opens']  = $o;
				$spec['closes'] = $c;
			}
			$out[] = $spec;
		}
		return $out;
	}

	/**
	 * Normalize HH:MM (accepts "9:00", "09.00", "9h30").
	 */
	public static function time( $t ) {
		$t = trim( (string) $t );
		if ( preg_match( '/^(\d{1,2})[:.h](\d{2})$/', $t, $m ) && (int) $m[1] <= 24 && (int) $m[2] < 60 ) {
			return sprintf( '%02d:%02d', (int) $m[1], (int) $m[2] );
		}
		return '';
	}

	public static function date( $d ) {
		$d = trim( (string) $d );
		return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) ? $d : '';
	}

	/**
	 * Short human summary, e.g. "Mon-Sun 11:30-14:00, 17:30-22:00".
	 */
	public static function summary( array $hours ) {
		$parts = array();
		foreach ( self::build( $hours ) as $spec ) {
			$days    = array_map(
				static function ( $d ) {
					return substr( $d, 0, 3 );
				},
				$spec['dayOfWeek']
			);
			$parts[] = implode( ', ', $days ) . ' ' . $spec['opens'] . '-' . $spec['closes'];
		}
		return implode( '; ', $parts );
	}
}

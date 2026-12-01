<?php
namespace HJL\AnswerReadySEO\Admin;

use HJL\AnswerReadySEO\Core\Options;

defined( 'ABSPATH' ) || exit;

/**
 * Small helpers to render settings fields bound to Options (name="ars[section][key]").
 */
class Ui {

	public static function name( $section, $key ) {
		return 'ars[' . $section . '][' . $key . ']';
	}

	public static function id( $section, $key ) {
		return 'ars-' . $section . '-' . $key;
	}

	/**
	 * @param string $section Section.
	 * @param string $key     Key.
	 * @param string $label   Label.
	 * @param string $type    text|textarea|bool|int|select|url|lines|ids|password.
	 * @param string $help    Help text.
	 * @param array  $choices value => label (select).
	 */
	public static function row( $section, $key, $label, $type = 'text', $help = '', array $choices = array() ) {
		$val = Options::get( $section . '.' . $key );
		$id  = self::id( $section, $key );
		$n   = self::name( $section, $key );
		echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label></th><td>';
		switch ( $type ) {
			case 'bool':
				echo '<label><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $n ) . '" value="1" ' . checked( ! empty( $val ), true, false ) . '> ' . esc_html( $help ) . '</label>';
				$help = '';
				break;
			case 'textarea':
				echo '<textarea class="large-text" rows="4" id="' . esc_attr( $id ) . '" name="' . esc_attr( $n ) . '">' . esc_textarea( (string) $val ) . '</textarea>';
				break;
			case 'lines':
				echo '<textarea class="large-text code" rows="4" id="' . esc_attr( $id ) . '" name="' . esc_attr( $n ) . '">' . esc_textarea( implode( "\n", (array) $val ) ) . '</textarea>';
				break;
			case 'ids':
				echo '<input type="text" class="regular-text code" id="' . esc_attr( $id ) . '" name="' . esc_attr( $n ) . '" value="' . esc_attr( implode( ', ', (array) $val ) ) . '">';
				break;
			case 'int':
				echo '<input type="number" min="0" class="small-text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $n ) . '" value="' . esc_attr( (string) (int) $val ) . '">';
				break;
			case 'select':
				echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $n ) . '">';
				foreach ( $choices as $v => $l ) {
					echo '<option value="' . esc_attr( (string) $v ) . '" ' . selected( (string) $val, (string) $v, false ) . '>' . esc_html( $l ) . '</option>';
				}
				echo '</select>';
				break;
			case 'url':
				echo '<input type="url" class="regular-text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $n ) . '" value="' . esc_attr( (string) $val ) . '">';
				break;
			default:
				echo '<input type="text" class="regular-text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $n ) . '" value="' . esc_attr( (string) $val ) . '">';
		}
		if ( '' !== $help ) {
			echo '<p class="description">' . esc_html( $help ) . '</p>';
		}
		echo '</td></tr>';
	}

	/**
	 * Repeater of rows with fixed columns (Options type "rows").
	 *
	 * @param string $section Section.
	 * @param string $key     Key.
	 * @param string $label   Label.
	 * @param array  $cols    column => placeholder.
	 * @param string $help    Help.
	 */
	public static function rows_field( $section, $key, $label, array $cols, $help = '' ) {
		$rows = (array) Options::get( $section . '.' . $key );
		$n    = self::name( $section, $key );
		echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td><div class="ars-repeater" data-next="' . esc_attr( (string) count( $rows ) ) . '">';
		$tpl = function ( $i, $row ) use ( $n, $cols ) {
			echo '<div class="ars-repeater-row">';
			foreach ( $cols as $c => $ph ) {
				echo '<input type="text" name="' . esc_attr( $n . '[' . $i . '][' . $c . ']' ) . '" value="' . esc_attr( isset( $row[ $c ] ) ? $row[ $c ] : '' ) . '" placeholder="' . esc_attr( $ph ) . '"> ';
			}
			echo '<button type="button" class="button-link ars-repeater-remove">' . esc_html__( 'Remove', 'lz-seo-neo' ) . '</button></div>';
		};
		foreach ( $rows as $i => $row ) {
			$tpl( $i, $row );
		}
		echo '<script type="text/template" class="ars-repeater-tpl">';
		ob_start();
		$tpl( '__i__', array() );
		echo str_replace( '</script', '<\/script', ob_get_clean() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts above.
		echo '</script>';
		echo '<p><button type="button" class="button ars-repeater-add">' . esc_html__( 'Add row', 'lz-seo-neo' ) . '</button></p></div>';
		if ( '' !== $help ) {
			echo '<p class="description">' . esc_html( $help ) . '</p>';
		}
		echo '</td></tr>';
	}

	public static function section_open( array $sections ) {
		foreach ( $sections as $s ) {
			echo '<input type="hidden" name="ars[' . esc_attr( $s ) . '][__posted]" value="1">';
		}
	}

	public static function notice( $type, $msg ) {
		echo '<div class="notice notice-' . esc_attr( $type ) . ' is-dismissible"><p>' . esc_html( $msg ) . '</p></div>';
	}

	public static function score_badge( $score ) {
		if ( null === $score || '' === $score ) {
			return '<span class="ars-badge ars-na">–</span>';
		}
		$band = \HJL\AnswerReadySEO\Analysis\Analyzer::band( (int) $score );
		return '<span class="ars-badge ars-' . esc_attr( $band ) . '">' . (int) $score . '</span>';
	}
}

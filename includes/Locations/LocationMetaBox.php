<?php
namespace HJL\AnswerReadySEO\Locations;

use HJL\AnswerReadySEO\Core\Options;
use HJL\AnswerReadySEO\Schema\OpeningHours;

defined( 'ABSPATH' ) || exit;

/**
 * Admin fields for the Location post type.
 */
class LocationMetaBox {

	public static function init() {
		add_action( 'add_meta_boxes_' . Locations::CPT, array( __CLASS__, 'add' ) );
		add_action( 'save_post_' . Locations::CPT, array( __CLASS__, 'save' ), 10, 2 );
	}

	public static function add() {
		add_meta_box( 'ars-location', __( 'Location details', 'lz-seo-neo' ), array( __CLASS__, 'render' ), Locations::CPT, 'normal', 'high' );
	}

	private static function input( $name, $value, $label, $type = 'text', $attrs = '', $help = '' ) {
		printf(
			'<p class="ars-field"><label><span class="ars-label">%1$s</span><input type="%2$s" name="ars_loc[%3$s]" value="%4$s" class="regular-text" %5$s></label>%6$s</p>',
			esc_html( $label ),
			esc_attr( $type ),
			esc_attr( $name ),
			esc_attr( $value ),
			$attrs, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static attribute strings only.
			'' !== $help ? '<span class="description">' . esc_html( $help ) . '</span>' : ''
		);
	}

	public static function render( $post ) {
		wp_nonce_field( 'ars_save_location', 'ars_loc_nonce' );
		$meta = get_post_meta( $post->ID, '_ars_loc', true );
		$l    = array_replace_recursive( Locations::defaults(), is_array( $meta ) ? $meta : array() );
		echo '<div class="ars-box">';
		echo '<p class="ars-field"><label><span class="ars-label">' . esc_html__( 'Business type (schema.org)', 'lz-seo-neo' ) . '</span><select name="ars_loc[business_type]"><option value="">' . esc_html__( 'Use the site default', 'lz-seo-neo' ) . '</option>';
		foreach ( \HJL\AnswerReadySEO\Core\Industry::business_types() as $type => $label ) {
			echo '<option value="' . esc_attr( $type ) . '" ' . selected( $l['business_type'], $type, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></label><span class="description">' . esc_html__( 'Pick the most specific type. Restaurant fields below apply to food businesses only.', 'lz-seo-neo' ) . '</span></p>';
		echo '<h4>' . esc_html__( 'Name, address and contact (NAP)', 'lz-seo-neo' ) . '</h4>';
		echo '<p class="description">' . esc_html__( 'The location title above is the business name. Keep name, address and phone identical on your site, Google Business Profile, TripAdvisor and other listings.', 'lz-seo-neo' ) . '</p>';
		self::input( 'street', $l['street'], __( 'Street address', 'lz-seo-neo' ) );
		self::input( 'ward', $l['ward'], __( 'Ward', 'lz-seo-neo' ) );
		self::input( 'district', $l['district'], __( 'District', 'lz-seo-neo' ) );
		self::input( 'city', $l['city'], __( 'City', 'lz-seo-neo' ) );
		self::input( 'region', $l['region'], __( 'Region / province', 'lz-seo-neo' ) );
		self::input( 'postal', $l['postal'], __( 'Postal code', 'lz-seo-neo' ) );
		self::input( 'country', $l['country'], __( 'Country (2-letter code, e.g. US, VN, ID)', 'lz-seo-neo' ), 'text', 'maxlength="2"' );
		self::input( 'lat', $l['lat'], __( 'Latitude', 'lz-seo-neo' ) );
		self::input( 'lng', $l['lng'], __( 'Longitude', 'lz-seo-neo' ) );
		self::input( 'phone', $l['phone'], __( 'Phone', 'lz-seo-neo' ), 'text', '', __( 'International format recommended, e.g. +84 28 3823 1234.', 'lz-seo-neo' ) );
		self::input( 'email', $l['email'], __( 'Email', 'lz-seo-neo' ), 'email' );

		echo '<h4>' . esc_html__( 'Business details', 'lz-seo-neo' ) . '</h4>';
		self::input( 'cuisine', implode( ', ', $l['cuisine'] ), __( 'Cuisine (food businesses only, comma separated)', 'lz-seo-neo' ), 'text', '', __( 'Example: Steakhouse, American, Seafood', 'lz-seo-neo' ) );
		self::input( 'price_range', $l['price_range'], __( 'Price range', 'lz-seo-neo' ), 'text', '', __( 'Example: $$$ or 800.000-2.000.000 VND', 'lz-seo-neo' ) );
		self::input( 'reservation_url', $l['reservation_url'], __( 'Booking / reservation URL (e.g. TableCheck, appointment page)', 'lz-seo-neo' ), 'url' );
		echo '<p class="ars-field"><label><span class="ars-label">' . esc_html__( 'Same as (one URL per line)', 'lz-seo-neo' ) . '</span><textarea name="ars_loc[same_as]" rows="4" class="large-text">' . esc_textarea( implode( "\n", $l['same_as'] ) ) . '</textarea></label><span class="description">' . esc_html__( 'Google Business Profile, TripAdvisor, Facebook, Instagram and other official profiles.', 'lz-seo-neo' ) . '</span></p>';

		echo '<h4>' . esc_html__( 'Linked pages', 'lz-seo-neo' ) . '</h4>';
		echo '<p class="ars-field"><label><span class="ars-label">' . esc_html__( 'Location page', 'lz-seo-neo' ) . '</span>';
		wp_dropdown_pages( array( 'name' => 'ars_loc[location_page_id]', 'selected' => (int) $l['location_page_id'], 'show_option_none' => __( '— None —', 'lz-seo-neo' ), 'option_none_value' => 0 ) );
		echo '</label></p>';
		echo '<p class="ars-field"><label><span class="ars-label">' . esc_html__( 'Menu page', 'lz-seo-neo' ) . '</span>';
		wp_dropdown_pages( array( 'name' => 'ars_loc[menu_page_id]', 'selected' => (int) $l['menu_page_id'], 'show_option_none' => __( '— None —', 'lz-seo-neo' ), 'option_none_value' => 0 ) );
		echo '</label></p>';

		$tax = (string) Options::get( 'schema.location_tax', 'locations' );
		if ( taxonomy_exists( $tax ) ) {
			$terms = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false ) );
			echo '<p class="ars-field"><label><span class="ars-label">' . esc_html__( 'WooCommerce "Locations" term', 'lz-seo-neo' ) . '</span><select name="ars_loc[woo_term_id]"><option value="0">' . esc_html__( '— None —', 'lz-seo-neo' ) . '</option>';
			if ( ! is_wp_error( $terms ) ) {
				foreach ( $terms as $t ) {
					printf( '<option value="%d"%s>%s</option>', (int) $t->term_id, selected( (int) $l['woo_term_id'], (int) $t->term_id, false ), esc_html( $t->name ) );
				}
			}
			echo '</select></label><span class="description">' . esc_html__( 'Menu items tagged with this term appear in this location\'s menu schema.', 'lz-seo-neo' ) . '</span></p>';
		}
		printf( '<p class="ars-field"><label><input type="checkbox" name="ars_loc[is_primary]" value="1" %s> %s</label></p>', checked( ! empty( $l['is_primary'] ), true, false ), esc_html__( 'Primary location (used on the home page and in title variables)', 'lz-seo-neo' ) );

		echo '<h4>' . esc_html__( 'Opening hours', 'lz-seo-neo' ) . '</h4>';
		echo '<p class="description">' . esc_html__( 'Add one or two ranges per day (for example lunch and dinner). Leave blank when closed.', 'lz-seo-neo' ) . '</p>';
		echo '<table class="ars-hours"><thead><tr><th>' . esc_html__( 'Day', 'lz-seo-neo' ) . '</th><th colspan="2">' . esc_html__( 'Range 1', 'lz-seo-neo' ) . '</th><th colspan="2">' . esc_html__( 'Range 2', 'lz-seo-neo' ) . '</th></tr></thead><tbody>';
		$names = array( 'mon' => __( 'Monday', 'lz-seo-neo' ), 'tue' => __( 'Tuesday', 'lz-seo-neo' ), 'wed' => __( 'Wednesday', 'lz-seo-neo' ), 'thu' => __( 'Thursday', 'lz-seo-neo' ), 'fri' => __( 'Friday', 'lz-seo-neo' ), 'sat' => __( 'Saturday', 'lz-seo-neo' ), 'sun' => __( 'Sunday', 'lz-seo-neo' ) );
		foreach ( $names as $key => $label ) {
			$ranges = isset( $l['hours'][ $key ] ) ? array_values( $l['hours'][ $key ] ) : array();
			echo '<tr><th>' . esc_html( $label ) . '</th>';
			for ( $i = 0; $i < 2; $i++ ) {
				$o = isset( $ranges[ $i ]['opens'] ) ? $ranges[ $i ]['opens'] : '';
				$c = isset( $ranges[ $i ]['closes'] ) ? $ranges[ $i ]['closes'] : '';
				printf( '<td><input type="time" name="ars_loc[hours][%1$s][%2$d][opens]" value="%3$s"></td><td><input type="time" name="ars_loc[hours][%1$s][%2$d][closes]" value="%4$s"></td>', esc_attr( $key ), (int) $i, esc_attr( $o ), esc_attr( $c ) );
			}
			echo '</tr>';
		}
		echo '</tbody></table>';

		echo '<h4>' . esc_html__( 'Special hours and holidays', 'lz-seo-neo' ) . '</h4>';
		echo '<div class="ars-repeater" data-next="' . esc_attr( count( $l['special_hours'] ) ) . '">';
		foreach ( array_values( $l['special_hours'] ) as $i => $row ) {
			self::special_row( $i, $row );
		}
		echo '</div>';
		echo '<script type="text/template" class="ars-repeater-tpl">';
		self::special_row( '__i__', array() );
		echo '</script>';
		echo '<p><button type="button" class="button ars-repeater-add">' . esc_html__( 'Add special hours', 'lz-seo-neo' ) . '</button></p>';

		echo '<h4>' . esc_html__( 'Google Business Profile values (manual)', 'lz-seo-neo' ) . '</h4>';
		echo '<p class="description">' . esc_html__( 'Paste the name, address and phone exactly as shown on your Google Business Profile. The audit compares them with the values above.', 'lz-seo-neo' ) . '</p>';
		foreach ( array( 'name' => __( 'GBP name', 'lz-seo-neo' ), 'address' => __( 'GBP address', 'lz-seo-neo' ), 'phone' => __( 'GBP phone', 'lz-seo-neo' ), 'url' => __( 'GBP profile URL', 'lz-seo-neo' ) ) as $k => $label ) {
			printf( '<p class="ars-field"><label><span class="ars-label">%s</span><input type="text" name="ars_loc[gbp][%s]" value="%s" class="regular-text"></label></p>', esc_html( $label ), esc_attr( $k ), esc_attr( $l['gbp'][ $k ] ) );
		}
		echo '</div>';
	}

	private static function special_row( $i, array $row ) {
		$row = array_merge( array( 'date_from' => '', 'date_to' => '', 'closed' => 0, 'opens' => '', 'closes' => '', 'label' => '' ), $row );
		printf(
			'<div class="ars-repeater-row"><input type="text" placeholder="%1$s" name="ars_loc[special_hours][%2$s][label]" value="%3$s"> <input type="date" name="ars_loc[special_hours][%2$s][date_from]" value="%4$s"> &rarr; <input type="date" name="ars_loc[special_hours][%2$s][date_to]" value="%5$s"> <label><input type="checkbox" name="ars_loc[special_hours][%2$s][closed]" value="1" %6$s> %7$s</label> <input type="time" name="ars_loc[special_hours][%2$s][opens]" value="%8$s"> <input type="time" name="ars_loc[special_hours][%2$s][closes]" value="%9$s"> <button type="button" class="button-link ars-repeater-remove">%10$s</button></div>',
			esc_attr__( 'Label (e.g. Tet holiday)', 'lz-seo-neo' ),
			esc_attr( (string) $i ),
			esc_attr( $row['label'] ),
			esc_attr( $row['date_from'] ),
			esc_attr( $row['date_to'] ),
			checked( ! empty( $row['closed'] ), true, false ),
			esc_html__( 'Closed', 'lz-seo-neo' ),
			esc_attr( $row['opens'] ),
			esc_attr( $row['closes'] ),
			esc_html__( 'Remove', 'lz-seo-neo' )
		);
	}

	public static function save( $post_id, $post ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! isset( $_POST['ars_loc_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ars_loc_nonce'] ) ), 'ars_save_location' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$raw = isset( $_POST['ars_loc'] ) && is_array( $_POST['ars_loc'] ) ? wp_unslash( $_POST['ars_loc'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized in Locations::sanitize().
		$rec = Locations::sanitize( $raw );
		update_post_meta( $post_id, '_ars_loc', $rec );
		if ( $rec['is_primary'] ) {
			// Only one primary location.
			foreach ( Locations::all() as $other ) {
				if ( (int) $other['id'] !== (int) $post_id && ! empty( $other['is_primary'] ) ) {
					$m               = get_post_meta( $other['id'], '_ars_loc', true );
					$m['is_primary'] = 0;
					update_post_meta( $other['id'], '_ars_loc', $m );
				}
			}
		}
		Locations::flush_cache();
	}
}

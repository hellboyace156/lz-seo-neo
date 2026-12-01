<?php
/**
 * Uninstall: removes data only when "Remove all data on uninstall" is enabled.
 */
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ars_uninstall_site() {
	global $wpdb;
	$opts = get_option( 'ars_options', array() );
	if ( empty( $opts['retention']['delete_on_uninstall'] ) ) {
		return;
	}
	foreach ( array( 'redirects', '404_log', 'bot_hits' ) as $t ) {
		$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'ars_' . $t ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'ars\\_%' OR option_name LIKE '\\_transient\\_ars\\_%' OR option_name LIKE '\\_transient\\_timeout\\_ars\\_%'" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	$wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE '\\_ars\\_%'" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	$wpdb->query( "DELETE FROM {$wpdb->termmeta} WHERE meta_key LIKE '\\_ars\\_%'" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	$ids = get_posts( array( 'post_type' => 'ars_location', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) );
	foreach ( $ids as $id ) {
		wp_delete_post( $id, true );
	}
	wp_clear_scheduled_hook( 'ars_daily_maintenance' );
	wp_clear_scheduled_hook( 'ars_indexnow_flush' );
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'number' => 0, 'fields' => 'ids' ) ) as $blog_id ) {
		switch_to_blog( $blog_id );
		ars_uninstall_site();
		restore_current_blog();
	}
} else {
	ars_uninstall_site();
}

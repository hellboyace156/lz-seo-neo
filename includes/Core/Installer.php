<?php
namespace HJL\AnswerReadySEO\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Activation, DB migrations, capabilities, cron.
 */
class Installer {

	public static function activate( $network_wide = false ) {
		if ( is_multisite() && $network_wide ) {
			foreach ( get_sites( array( 'number' => 0, 'fields' => 'ids' ) ) as $blog_id ) {
				switch_to_blog( $blog_id );
				self::install_site();
				restore_current_blog();
			}
			return;
		}
		self::install_site();
	}

	public static function deactivate() {
		wp_clear_scheduled_hook( 'ars_daily_maintenance' );
	}

	public static function install_site() {
		self::create_tables();
		self::add_caps();
		if ( false === get_option( Options::KEY, false ) ) {
			add_option( Options::KEY, Options::defaults(), '', 'yes' );
		}
		update_option( 'ars_db_version', ARS_DB_VERSION );
		update_option( 'ars_version', ARS_VERSION );
		if ( ! wp_next_scheduled( 'ars_daily_maintenance' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'ars_daily_maintenance' );
		}
	}

	/**
	 * Run on plugins_loaded: apply pending migrations.
	 */
	public static function maybe_upgrade() {
		$db = (int) get_option( 'ars_db_version', 0 );
		if ( $db < ARS_DB_VERSION || get_option( 'ars_version' ) !== ARS_VERSION ) {
			self::install_site();
		}
		if ( ! wp_next_scheduled( 'ars_daily_maintenance' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'ars_daily_maintenance' );
		}
	}

	public static function add_caps() {
		foreach ( array( 'administrator', 'editor' ) as $role_name ) {
			$role = get_role( $role_name );
			if ( $role ) {
				$role->add_cap( 'ars_manage_redirects' );
			}
		}
	}

	public static function table( $name ) {
		global $wpdb;
		return $wpdb->prefix . 'ars_' . $name;
	}

	public static function create_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();

		$redirects = self::table( 'redirects' );
		dbDelta(
			"CREATE TABLE {$redirects} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  source varchar(255) NOT NULL,
  source_hash char(32) NOT NULL,
  match_type varchar(10) NOT NULL DEFAULT 'exact',
  target text NULL,
  status smallint(6) NOT NULL DEFAULT 301,
  enabled tinyint(1) NOT NULL DEFAULT 1,
  origin varchar(20) NOT NULL DEFAULT 'manual',
  hits bigint(20) unsigned NOT NULL DEFAULT 0,
  last_hit datetime NULL,
  note varchar(255) NULL,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY source_match (source_hash,match_type),
  KEY enabled_type (enabled,match_type)
) {$charset};"
		);

		$log404 = self::table( '404_log' );
		dbDelta(
			"CREATE TABLE {$log404} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  url_hash char(32) NOT NULL,
  url varchar(2048) NOT NULL,
  referrer varchar(255) NULL,
  agent_class varchar(10) NOT NULL DEFAULT 'human',
  hits int(10) unsigned NOT NULL DEFAULT 1,
  first_seen datetime NOT NULL,
  last_seen datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY url_hash (url_hash),
  KEY last_seen (last_seen),
  KEY hits (hits)
) {$charset};"
		);

		$bots = self::table( 'bot_hits' );
		dbDelta(
			"CREATE TABLE {$bots} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  day date NOT NULL,
  bot varchar(40) NOT NULL,
  path_hash char(32) NOT NULL,
  path varchar(255) NOT NULL,
  status smallint(6) NOT NULL DEFAULT 200,
  hits int(10) unsigned NOT NULL DEFAULT 1,
  last_seen datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY uniq (day,bot,path_hash,status),
  KEY bot_day (bot,day),
  KEY day (day)
) {$charset};"
		);
	}

	public static function drop_tables() {
		global $wpdb;
		foreach ( array( 'redirects', '404_log', 'bot_hits' ) as $t ) {
			$wpdb->query( 'DROP TABLE IF EXISTS ' . self::table( $t ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- table name built from prefix.
		}
	}
}

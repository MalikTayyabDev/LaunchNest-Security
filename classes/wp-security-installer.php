<?php
if (!defined('ABSPATH')) {
	exit;//Exit if accessed directly
}

class LN_Security_Installer {

	private static $db_tasks = array(
		'2.0.2' => array(
			'clean_audit_log_stacktraces',
		),
		'2.0.9' => array(
			'update_table_column_to_timestamp',
		),
		'2.0.10' => array(
			'delete_ln_temp_configs_option',
		),
		'2.1.5' => array(
			'remove_message_store',
			'drop_redundant_index_logged_in_users_table',
			'update_scheduled_cron_tasks',
			'update_tables_to_innodb',
		),
	);

	/**
	 * Run installer function.
	 *
	 * @global wpdb            $wpdb
	 * @global LN_Security $ln_security
	 *
	 * @param boolean $is_activating - Plugin activation run_installer called
	 *
	 * @return void
	 */
	public static function run_installer($is_activating = false) {
		global $wpdb, $ln_security;
		if (function_exists('is_multisite') && is_multisite() && is_main_site()) {
			// check if it is a network activation - if so, run the activation function for each blog id
			$blogids = $wpdb->get_col("SELECT blog_id FROM $wpdb->blogs"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- There doesn't seem to be a documented alternative. Possible alternative get_sites(array('fields' => 'ids', 'number' => 0) but 'number' => 0 is not documented.
			foreach ($blogids as $blog_id) {
				switch_to_blog($blog_id);
				$ln_security->configs->load_config();
				LN_Security_Installer::create_db_tables();
				LN_Security_Installer::migrate_db_tables();
				LN_Security_Installer::check_tasks();
				LN_Security_Configure_Settings::add_option_values($is_activating);
				LN_Security_Configure_Settings::update_lnsec_db_version();
				restore_current_blog();
			}
			$ln_security->configs->load_config();
		} else {
			LN_Security_Installer::create_db_tables();
			LN_Security_Installer::migrate_db_tables();
			LN_Security_Installer::check_tasks();
			LN_Security_Configure_Settings::add_option_values($is_activating);
			LN_Security_Configure_Settings::update_lnsec_db_version();
		}

		if (!class_exists('Updraft_Tasks_Activation')) {
			require_once(LN_SECURITY_PATH . 'vendor/team-updraft/common-libs/src/updraft-tasks/class-updraft-tasks-activation.php');
		}
		Updraft_Tasks_Activation::init(LN_SECURITY_PLUGIN_SLUG);
		Updraft_Tasks_Activation::reinstall_if_needed();

		LN_Security_Installer::create_db_backup_dir(); // Create a backup dir in the WP uploads directory.
		LN_Security_Installer::remove_legacy_security_log_files(); // Remove the legacy logs directory from the plugin folder, if it still exists.
	}

	/**
	 * See if any database tasks need to be run, and perform them if so.
	 *
	 * @return void
	 */
	public static function check_tasks() {
		$our_version = LN_SECURITY_DB_VERSION;
		$db_version = get_option('lnsec_db_version');
		// database tasks not need to be run if first time install - false check added
		if (false != $db_version && version_compare($our_version, $db_version, '>')) {
			foreach (self::$db_tasks as $version => $updates) {
				if (version_compare($version, $db_version, '>')) {
					foreach ($updates as $update) {
						call_user_func(array(__CLASS__, $update));
					}
				}
			}
		}
	}

	public static function create_db_tables() {
		global $wpdb;

		if (!function_exists('dbDelta')) {
			require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
		}

		if (function_exists('is_multisite') && is_multisite()) {
			/*
			 * FIX for multisite table creation case:
			 * Although each table name is defined in a constant inside the wp-security-core.php,
			 * we need to do this step for multisite case because we need to refresh the $wpdb->prefix value
			 * otherwise it will contain the original blog id and not the current id we need.
			 *
			 */
			$lockout_tbl_name = $wpdb->prefix.'ln_login_lockdown';
			$ln_global_meta_tbl_name = $wpdb->prefix.'ln_global_meta';
			$ln_event_tbl_name = $wpdb->prefix.'ln_events';
			$perm_block_tbl_name = $wpdb->prefix.'ln_permanent_block';
		} else {
			$lockout_tbl_name = LNSEC_TBL_LOGIN_LOCKOUT;
			$ln_global_meta_tbl_name = LNSEC_TBL_GLOBAL_META_DATA;
			$ln_event_tbl_name = LNSEC_TBL_EVENTS;
			$perm_block_tbl_name = LNSEC_TBL_PERM_BLOCK;
		}

		$audit_log_tbl_name = LNSEC_TBL_AUDIT_LOG;
		$debug_log_tbl_name = LNSEC_TBL_DEBUG_LOG;
		$logged_in_users_tbl_name = LNSEC_TBL_LOGGED_IN_USERS;

		$charset_collate = '';
		if (!empty($wpdb->charset)) {
			$charset_collate = "DEFAULT CHARACTER SET $wpdb->charset";
		} else {
			$charset_collate = "DEFAULT CHARSET=utf8";
		}
		if (!empty($wpdb->collate)) {
			$charset_collate .= " COLLATE $wpdb->collate";
		}

		$ld_tbl_sql = "CREATE TABLE " . $lockout_tbl_name . " (
		id bigint(20) NOT NULL AUTO_INCREMENT,
		user_id bigint(20) NOT NULL,
		user_login VARCHAR(150) NOT NULL,
		lockdown_date datetime NOT NULL DEFAULT '1000-10-10 10:00:00',
		created INTEGER UNSIGNED,
		release_date datetime NOT NULL DEFAULT '1000-10-10 10:00:00',
		released INTEGER UNSIGNED,
		failed_login_ip varchar(100) NOT NULL DEFAULT '',
		lock_reason varchar(128) NOT NULL DEFAULT '',
		unlock_key varchar(128) NOT NULL DEFAULT '',
		is_lockout_email_sent tinyint(1) NOT NULL DEFAULT '1',
		backtrace_log text NOT NULL,
		ip_lookup_result LONGTEXT DEFAULT NULL,
		PRIMARY KEY  (id),
		  KEY failed_login_ip (failed_login_ip),
		  KEY is_lockout_email_sent (is_lockout_email_sent),
		  KEY unlock_key (unlock_key)
		) ENGINE=InnoDB " . $charset_collate . ";";
		dbDelta($ld_tbl_sql);

		$gm_tbl_sql = "CREATE TABLE " . $ln_global_meta_tbl_name . " (
		meta_id bigint(20) NOT NULL auto_increment,
		date_time datetime NOT NULL default '1000-10-10 10:00:00',
		created INTEGER UNSIGNED,
		meta_key1 varchar(255) NOT NULL,
		meta_key2 varchar(255) NOT NULL,
		meta_key3 varchar(255) NOT NULL,
		meta_key4 varchar(255) NOT NULL,
		meta_key5 varchar(255) NOT NULL,
		meta_value1 varchar(255) NOT NULL,
		meta_value2 text NOT NULL,
		meta_value3 text NOT NULL,
		meta_value4 longtext NOT NULL,
		meta_value5 longtext NOT NULL,
		PRIMARY KEY  (meta_id)
		) ENGINE=InnoDB " . $charset_collate . ";";
		dbDelta($gm_tbl_sql);

		$evt_tbl_sql = "CREATE TABLE " . $ln_event_tbl_name . " (
		id bigint(20) NOT NULL AUTO_INCREMENT,
		event_type VARCHAR(150) NOT NULL DEFAULT '',
		username VARCHAR(150),
		user_id bigint(20),
		event_date datetime NOT NULL DEFAULT '1000-10-10 10:00:00',
		created INTEGER UNSIGNED,
		ip_or_host varchar(100),
		referer_info varchar(255),
		url varchar(255),
		country_code varchar(50),
		event_data longtext,
		PRIMARY KEY  (id)
		) ENGINE=InnoDB " . $charset_collate . ";";
		dbDelta($evt_tbl_sql);

		$pb_tbl_sql = "CREATE TABLE " . $perm_block_tbl_name . " (
		id bigint(20) NOT NULL AUTO_INCREMENT,
		blocked_ip varchar(100) NOT NULL DEFAULT '',
		block_reason varchar(128) NOT NULL DEFAULT '',
		country_origin varchar(50) NOT NULL DEFAULT '',
		blocked_date datetime NOT NULL DEFAULT '1000-10-10 10:00:00',
		created INTEGER UNSIGNED,
		unblock tinyint(1) NOT NULL DEFAULT '0',
		PRIMARY KEY  (id),
		KEY blocked_ip (blocked_ip)
		) ENGINE=InnoDB " . $charset_collate . ";";
		dbDelta($pb_tbl_sql);

		$audit_log_tbl_sql = "CREATE TABLE " . $audit_log_tbl_name . " (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			network_id bigint(20) NOT NULL DEFAULT '0',
			site_id bigint(20) NOT NULL DEFAULT '0',
			username varchar(60) NOT NULL DEFAULT '',
			ip VARCHAR(45) NOT NULL DEFAULT '',
			level varchar(25) NOT NULL DEFAULT '',
			event_type varchar(25) NOT NULL DEFAULT '',
			details text NOT NULL,
			stacktrace text NOT NULL,
			created INTEGER UNSIGNED,
			country_code varchar(50),
			PRIMARY KEY  (id),
			INDEX username (username),
			INDEX ip (ip),
			INDEX level (level),
			INDEX event_type (event_type)
			) ENGINE=InnoDB " . $charset_collate . ";";
		dbDelta($audit_log_tbl_sql);

		$debug_log_tbl_sql = "CREATE TABLE " . $debug_log_tbl_name . " (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			created datetime NOT NULL DEFAULT '1000-10-10 10:00:00',
			logtime INTEGER UNSIGNED,
			level varchar(25) NOT NULL DEFAULT '',
			network_id bigint(20) NOT NULL DEFAULT '0',
			site_id bigint(20) NOT NULL DEFAULT '0',
			message text NOT NULL,
			type varchar(25) NOT NULL DEFAULT '',
			PRIMARY KEY  (id)
			) ENGINE=InnoDB " . $charset_collate . ";";
		dbDelta($debug_log_tbl_sql);

		$liu_tbl_sql = "CREATE TABLE " . $logged_in_users_tbl_name . " (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			user_id bigint(20) NOT NULL,
			username varchar(60) NOT NULL DEFAULT '',
			ip_address varchar(45) NOT NULL DEFAULT '',
			site_id bigint(20) NOT NULL,
			created integer UNSIGNED,
			expires integer UNSIGNED,
			PRIMARY KEY (id),
			UNIQUE KEY unique_user_id (user_id),
			INDEX created (created),
			INDEX expires (expires),
			INDEX site_id (site_id)
			) ENGINE=InnoDB " . $charset_collate . ";";
		dbDelta($liu_tbl_sql);
	}

	/**
	 * This function will handle any database table migrations
	 *
	 * @return void
	 */
	public static function migrate_db_tables() {
		global $wpdb;

		if (function_exists('is_multisite') && is_multisite()) {
			/*
			 * FIX for multisite table creation case:
			 * Although each table name is defined in a constant inside the wp-security-core.php,
			 * we need to do this step for multisite case because we need to refresh the $wpdb->prefix value
			 * otherwise it will contain the original blog id and not the current id we need.
			 *
			 */
			$failed_login_tbl_name = $wpdb->prefix.'ln_failed_logins';
			$login_activity_tbl_name = $wpdb->prefix.'ln_login_activity';
			
		} else {
			$failed_login_tbl_name = LNSEC_TBL_FAILED_LOGINS;
			$login_activity_tbl_name = LNSEC_TBL_USER_LOGIN_ACTIVITY;
		}

		$audit_log_tbl_name = LNSEC_TBL_AUDIT_LOG;
		$network_id = get_current_network_id();
		$site_id = get_current_blog_id();

		$table_exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($failed_login_tbl_name))); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- There doesn't seem to be an alternative.
		if ($table_exists) {
			$import_details = array(
				'failed_login' => array(
					'imported' => true,
				)
			);
			$import_details = wp_json_encode($import_details, true);
			$table_migration_details = array(
				'table_migration' => array(
					'success' => true,
					'from_table' => $failed_login_tbl_name,
					'to_table' => $audit_log_tbl_name
				)
			);

			if (false === $wpdb->query($wpdb->prepare("INSERT INTO $audit_log_tbl_name (network_id, site_id, username, ip, level, event_type, details, stacktrace, created) SELECT %d AS network_id, %d AS site_id, fl.user_login AS username, fl.login_attempt_ip AS ip, 'warning' AS level, 'Failed login' AS event_type, %s AS details, '' AS stacktrace, UNIX_TIMESTAMP(fl.failed_login_date) AS created FROM $failed_login_tbl_name fl", $network_id, $site_id, $import_details))) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- We can't use %i because our plugin supports wordpress < 6.2.
				$table_migration_details['table_migration']['success'] = false;
				do_action('ln_record_event', 'table_migration', $table_migration_details, 'error');
			} else {
				do_action('ln_record_event', 'table_migration', $table_migration_details, 'info');
				$wpdb->query("DROP TABLE IF EXISTS `$failed_login_tbl_name`"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- We can't use %i because our plugin supports wordpress < 6.2.
			}
		}

		$table_exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($login_activity_tbl_name))); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- There doesn't seem to be an alternative.
		if ($table_exists) {
			$wpdb->query("DROP TABLE IF EXISTS `$login_activity_tbl_name`"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- We can't use %i because our plugin supports wordpress < 6.2.
		}
	}

	/**
	 * This function will run SQL to clean sensitive information from the audit log table stacktrace
	 *
	 * @return void
	 */
	public static function clean_audit_log_stacktraces() {
		global $wpdb;
		$wpdb->query("UPDATE ".LNSEC_TBL_AUDIT_LOG." SET stacktrace = '' WHERE event_type = 'failed_login' OR event_type = 'successful_login' OR event_type = 'user_registration'"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- We can't use %i because our plugin supports wordpress < 6.2.
	}

	/**
	 * This function will update the table datetime column to timestamp with backward compatibility
	 *
	 * @return void
	 */
	public static function update_table_column_to_timestamp() {
		$db_version = get_option('lnsec_db_version', '1.0');
		if (version_compare('2.0.8', $db_version, '>')) {
			self::update_column_to_timestamp(LNSEC_TBL_EVENTS, 'event_date', 'created');
			self::update_column_to_timestamp(LNSEC_TBL_LOGIN_LOCKOUT, 'lockdown_date', 'created');
			self::update_column_to_timestamp(LNSEC_TBL_LOGIN_LOCKOUT, 'release_date', 'released');
		}
		
		if (version_compare('2.0.9', $db_version, '>')) {
			self::update_column_to_timestamp(LNSEC_TBL_PERM_BLOCK, 'blocked_date', 'created');
			self::update_column_to_timestamp(LNSEC_TBL_GLOBAL_META_DATA, 'date_time', 'created');
			self::update_column_to_timestamp(LNSEC_TBL_DEBUG_LOG, 'created', 'logtime');
		}
	}

	/**
	 * Update the table column to UTC timestamp not depending on the timezone of the user or server settings
	 *
	 * @global wpdb $wpdb
	 *
	 * @param string $table_name
	 * @param string $field_datetime
	 * @param string $field_timestamp
	 *
	 * @return boolean - returns the rows updated or not
	 */
	public static function update_column_to_timestamp($table_name, $field_datetime, $field_timestamp) {
		global $wpdb;
		//MySQL UNIX_TIMESTAMP will convert datetime based on local timezone not UTC
		$offset = $wpdb->get_var("SELECT TIMESTAMPDIFF(SECOND, NOW(), UTC_TIMESTAMP())"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- There doesn't seem to be an alternative.
		if (LNSEC_TBL_PERM_BLOCK == $table_name || LNSEC_TBL_GLOBAL_META_DATA == $table_name || LNSEC_TBL_DEBUG_LOG == $table_name) {
			//User local settings date time saved offset timezone needs to removed for UTC correct value
			$offset += LN_Security_Utility::get_wp_timezone()->getOffset(new DateTime('now', new DateTimeZone('UTC')));
		}
		if (function_exists('is_multisite') && is_multisite() && LNSEC_TBL_EVENTS == $table_name) {
			$table_name = $wpdb->prefix.'ln_events';
		} elseif (function_exists('is_multisite') && is_multisite() && LNSEC_TBL_LOGIN_LOCKOUT == $table_name) {
			$table_name = $wpdb->prefix.'ln_login_lockdown';
		} elseif (function_exists('is_multisite') && is_multisite() && LNSEC_TBL_PERM_BLOCK == $table_name) {
			$table_name = $wpdb->prefix.'ln_permanent_block';
		} elseif (function_exists('is_multisite') && is_multisite() && LNSEC_TBL_GLOBAL_META_DATA == $table_name) {
			$table_name = $wpdb->prefix.'ln_global_meta';
		} elseif (function_exists('is_multisite') && is_multisite() && LNSEC_TBL_DEBUG_LOG == $table_name) {
			$table_name = $wpdb->prefix.'ln_debug_log';
		}
		//offset to make sure UTC timestamp updated
		$wpdb->query($wpdb->prepare("UPDATE $table_name SET $field_timestamp = (UNIX_TIMESTAMP($field_datetime) - %d)", $offset)); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- We can't use %i because our plugin supports wordpress < 6.2.
	}

	/**
	 * Deletes the ln_temp_configs option if present.
	 *
	 * @return void
	 */
	public static function delete_ln_temp_configs_option() {
		delete_option('ln_temp_configs');
	}

	/**
	 * Removes the message store DB if it exists
	 *
	 * @global wpdb $wpdb
	 * @return void
	 */
	public static function remove_message_store() {
		global $wpdb;

		$table_name = $wpdb->prefix.'ln_message_store';
		
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- PCP warning. Table names can't be prepared.
		$wpdb->query("DROP TABLE IF EXISTS `$table_name`");
	}

	/**
	 * Drops the redundant non-unique user_id index from the logged in users table.
	 *
	 * The UNIQUE KEY unique_user_id (user_id) already indexes the same column and satisfies the same lookups.
	 *
	 * @global wpdb $wpdb
	 *
	 * @return void
	 */
	public static function drop_redundant_index_logged_in_users_table() {
		global $wpdb;

		$logged_in_users_tbl_name = LNSEC_TBL_LOGGED_IN_USERS;

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter -- We can't use $wpdb->prepare with %i because our plugin supports WordPress < 6.2.
		// On multisite this table is network-wide, so this task runs once per blog against the same table. Check the index still exists so repeat runs are a no-op rather than an error.
		// Non_unique = 1 restricts this to the redundant non-unique index, so we can never drop a unique key that happens to be named user_id.
		$index_exists = $wpdb->get_results("SHOW INDEX FROM `$logged_in_users_tbl_name` WHERE Key_name = 'user_id' AND Non_unique = 1");

		if (!empty($index_exists)) {
			$wpdb->query("ALTER TABLE `$logged_in_users_tbl_name` DROP INDEX `user_id`");
		}
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter
	}

	/**
	 * Alters all of the LaunchNest tables to use InnoDB if they are not already using InnoDB and are not too large.
	 *
	 * @global wpdb $wpdb
	 * @global LN_Security $ln_security
	 *
	 * @return void
	 */
	public static function update_tables_to_innodb() {
		global $wpdb, $ln_security;

		if (function_exists('is_multisite') && is_multisite()) {
			/*
			 * FIX for multisite table creation case:
			 * Although each table name is defined in a constant inside the wp-security-core.php,
			 * we need to do this step for multisite case because we need to refresh the $wpdb->prefix value
			 * otherwise it will contain the original blog id and not the current id we need.
			 *
			 */
			$lockout_tbl_name = $wpdb->prefix.'ln_login_lockdown';
			$ln_global_meta_tbl_name = $wpdb->prefix.'ln_global_meta';
			$ln_event_tbl_name = $wpdb->prefix.'ln_events';
			$perm_block_tbl_name = $wpdb->prefix.'ln_permanent_block';
		} else {
			$lockout_tbl_name = LNSEC_TBL_LOGIN_LOCKOUT;
			$ln_global_meta_tbl_name = LNSEC_TBL_GLOBAL_META_DATA;
			$ln_event_tbl_name = LNSEC_TBL_EVENTS;
			$perm_block_tbl_name = LNSEC_TBL_PERM_BLOCK;
		}

		$audit_log_tbl_name = LNSEC_TBL_AUDIT_LOG;
		$debug_log_tbl_name = LNSEC_TBL_DEBUG_LOG;
		$logged_in_users_tbl_name = LNSEC_TBL_LOGGED_IN_USERS;

		$table_names = array(
			$lockout_tbl_name,
			$ln_global_meta_tbl_name,
			$ln_event_tbl_name,
			$perm_block_tbl_name,
			$audit_log_tbl_name,
			$debug_log_tbl_name,
			$logged_in_users_tbl_name,
		);

		$skipped_table_names = array();

		foreach ($table_names as $table_name) {
			// phpcs:disable WordPress.DB.DirectDatabaseQuery -- No alternative.
			$result = $wpdb->get_row($wpdb->prepare("SELECT DATA_LENGTH, INDEX_LENGTH, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s", $table_name), ARRAY_A);

			if (isset($result['DATA_LENGTH']) && isset($result['INDEX_LENGTH']) && isset($result['ENGINE']) && 'InnoDB' !== $result['ENGINE']) {
				$table_size = (int) $result['DATA_LENGTH'] + (int) $result['INDEX_LENGTH'];

				if ($table_size < 10 * MB_IN_BYTES) { // Only update the table if its size is less than 10MB
					// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- We can't use %i because our plugin supports wordpress < 6.2.
					$wpdb->query("ALTER TABLE $table_name ENGINE=InnoDB");
				} else {
					$skipped_table_names[] = $table_name;
				}
			}
			// phpcs:enable WordPress.DB.DirectDatabaseQuery
		}

		$ln_security->configs->set_value('ln_innodb_skipped_tables', $skipped_table_names, true);
	}
	
	/**
	 * Clear existing scheduled cron tasks and re-register them.
	 *
	 * Useful when cron intervals/hooks may have changed (e.g. after a
	 * settings update or plugin upgrade) and need to be reset cleanly.
	 *
	 * @return void
	 */
	public static function update_scheduled_cron_tasks() {
		wp_clear_scheduled_hook('ln_hourly_cron_event');
		wp_clear_scheduled_hook('ln_daily_cron_event');
		wp_clear_scheduled_hook('ln_clean_old_events');
		wp_clear_scheduled_hook('ln_weekly_cron_event');
		if (did_action('init')) {
			self::set_cron_tasks_upon_activation();
		} else {
			add_action('init', array(__CLASS__, 'set_cron_tasks_upon_activation')); // The cron schedule uses translation, so the init hook is required.
		}
	}

	public static function create_db_backup_dir() {
		global $ln_security;
		// phpcs:disable WordPress.WP.AlternativeFunctions -- WP_Filesystem is not appropriate here.
		//Create our folder in the "wp-content" directory
		$ln_dir = WP_CONTENT_DIR . '/' . LN_SECURITY_BACKUPS_DIR_NAME;
		if (!is_dir($ln_dir) && is_writable(WP_CONTENT_DIR)) {
			mkdir($ln_dir, 0755, true);
			//Let's also create an empty index.html file in this folder
			$index_file = $ln_dir . '/index.html';
			$handle = fopen($index_file, 'w'); //or die('Cannot open file:  '.$index_file);
			fclose($handle);
		}
		$server_type = LN_Security_Utility::get_server_type();
		//Only create .htaccess if server is the right type
		if ('apache' == $server_type || 'litespeed' == $server_type) {
			$file = $ln_dir . '/.htaccess';
			if (!file_exists($file)) {
				//Create an .htaccess file
				//Write some rules which will only allow people originating from wp admin page to download the DB backup
				$rules = '';
				$rules .= 'order deny,allow' . PHP_EOL;
				$rules .= 'deny from all' . PHP_EOL;
				$write_result = file_put_contents($file, $rules);
				if (false === $write_result) {
					$ln_security->debug_logger->log_debug("Creation of .htaccess file in " . LN_SECURITY_BACKUPS_DIR_NAME . " directory failed!", 4);
				}
			}
		}
		// phpcs:enable WordPress.WP.AlternativeFunctions -- WP_Filesystem is not appropriate here.
	}

	/**
	 * Removes the legacy security log directory and its files from the plugin folder, if they still exist.
	 *
	 * Not a $db_tasks entry because this isn't a database migration - it's called directly from
	 * run_installer(), alongside create_db_backup_dir(), and is idempotent via the is_dir() guard.
	 *
	 * @return void
	 */
	public static function remove_legacy_security_log_files() {
		$legacy_logs_dir = LN_SECURITY_PATH . '/logs';

		if (is_dir($legacy_logs_dir)) {
			LN_Security_Utility_File::remove_local_directory($legacy_logs_dir);
		}
	}

	/**
	 * Setup LaunchNest cron tasks.
	 * Handles both single and multi-site (NW activation) cases.
	 *
	 * @global type $wpdb
	 *
	 * @return Void
	 */
	public static function set_cron_tasks_upon_activation() {
		require_once(__DIR__.'/wp-security-cronjob-handler.php');
		// It is required because we are going to schedule a 15-minute cron event upon activation.
		add_filter('cron_schedules', array('LN_Security_Cronjob_Handler', 'cron_schedules'));
		if (is_multisite() && is_main_site()) {
			global $wpdb;
			// check if it is a network activation
			$blogids = $wpdb->get_col("SELECT blog_id FROM $wpdb->blogs"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- There doesn't seem to be a documented alternative. Possible alternative get_sites(array('fields' => 'ids', 'number' => 0) but 'number' => 0 is not documented.
			foreach ($blogids as $blog_id) {
				switch_to_blog($blog_id);
				LN_Security_Installer::schedule_cron_events();
				do_action('ln_activation_complete');
				restore_current_blog();
			}
		} else {
			LN_Security_Installer::schedule_cron_events();
			do_action('ln_activation_complete');
		}
	}

	/**
	 * Helper function for scheduling LaunchNest cron events.
	 *
	 * @return Void
	 */
	public static function schedule_cron_events() {
		if (!wp_next_scheduled('ln_15_minutes_cron_event')) {
			wp_schedule_event(time(), 'ln-every-15-minutes', 'ln_15_minutes_cron_event'); // schedule a 15 minutes cron event.
		}
		if (!wp_next_scheduled('ln_hourly_cron_event')) {
			wp_schedule_event(time(), 'hourly', 'ln_hourly_cron_event'); // schedule an hourly cron event.
		}
		if (!wp_next_scheduled('ln_daily_cron_event')) {
			wp_schedule_event(time(), 'daily', 'ln_daily_cron_event'); // schedule an daily cron event.
		}
	}
}

<?php
/**
 * Block WordPress File Manager plugins from install and activation.
 *
 * Enforced server-side across admin UI, ZIP upload, AJAX, REST, and HTTP downloads.
 *
 * @package LaunchNest_Security
 */

if (!defined('ABSPATH')) {
	exit;
}

class LN_File_Manager_Guard {

	const OPTION = 'ln_security_file_manager_guard';
	const NOTICE_TRANSIENT = 'ln_security_file_manager_guard_notice';
	const DEACTIVATED_TRANSIENT = 'ln_security_file_manager_deactivated';

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'enabled' => 1,
			'custom_blocked_slugs' => array(),
			'custom_allow_slugs' => array(),
		);
	}

	/**
	 * Merged settings.
	 *
	 * @return array
	 */
	public static function get_settings() {
		$stored = get_option(self::OPTION, array());
		if (!is_array($stored)) {
			$stored = array();
		}
		$settings = array_merge(self::defaults(), $stored);
		$settings['enabled'] = empty($settings['enabled']) ? 0 : 1;
		$settings['custom_blocked_slugs'] = self::normalize_slug_list(isset($settings['custom_blocked_slugs']) ? $settings['custom_blocked_slugs'] : array());
		$settings['custom_allow_slugs'] = self::normalize_slug_list(isset($settings['custom_allow_slugs']) ? $settings['custom_allow_slugs'] : array());
		return $settings;
	}

	/**
	 * Persist admin settings.
	 *
	 * @param array $input Raw input.
	 * @return array
	 */
	public static function save_settings($input) {
		if (!is_array($input)) {
			$input = array();
		}
		$next = array(
			'enabled' => empty($input['enabled']) ? 0 : 1,
			'custom_blocked_slugs' => self::parse_slug_textarea(isset($input['custom_blocked_slugs']) ? $input['custom_blocked_slugs'] : ''),
			'custom_allow_slugs' => self::parse_slug_textarea(isset($input['custom_allow_slugs']) ? $input['custom_allow_slugs'] : ''),
		);
		update_option(self::OPTION, $next, false);
		return self::get_settings();
	}

	/**
	 * Whether enforcement is enabled.
	 *
	 * @return bool
	 */
	public static function is_enabled() {
		$settings = self::get_settings();
		return !empty($settings['enabled']);
	}

	/**
	 * Built-in blocked slugs (File Manager family).
	 *
	 * @return string[]
	 */
	public static function default_blocked_slugs() {
		return array(
			'wp-file-manager',
			'wp-file-manager-pro',
			'file-manager',
			'file-manager-advanced',
			'file-manager-advanced-pro',
			'advanced-file-manager',
			'filester',
			'filester-file-manager',
			'elfinder',
			'wp-elfinder',
			'library-filemanager',
			'responsive-filemanager',
			'tiny-file-manager',
			'tinyfilemanager',
			'filemanager',
			'file-manager-permissions',
			'bit-file-manager',
			'ninja-file-manager',
			'pvt-file-manager',
			'fs-filemanager',
			'wp-filemanager',
			'wp-file-manager-elementor',
		);
	}

	/**
	 * Effective blocked slug list (built-in + custom).
	 *
	 * @return string[]
	 */
	public static function blocked_slugs() {
		$settings = self::get_settings();
		$merged = array_merge(self::default_blocked_slugs(), $settings['custom_blocked_slugs']);
		return array_values(array_unique($merged));
	}

	/**
	 * Effective allowlist (built-in non-managers + custom).
	 *
	 * @return string[]
	 */
	public static function allow_slugs() {
		$builtin = array(
			'filebird',
			'filebird-pro',
			'download-manager',
			'wordpress-download-manager',
			'media-library-file-size',
			'media-file-renamer',
			'enable-media-replace',
			'wp-file-upload',
			'drag-and-drop-multiple-file-upload-contact-form-7',
			'wpforms',
			'formidable',
		);
		$settings = self::get_settings();
		return array_values(array_unique(array_merge($builtin, $settings['custom_allow_slugs'])));
	}

	/**
	 * Installed plugins that currently match block rules.
	 *
	 * @return array plugin_file => Name
	 */
	public static function get_installed_blocked_plugins() {
		$found = array();
		if (!function_exists('get_plugins')) {
			if (!defined('ABSPATH')) {
				return $found;
			}
			$plugin_admin = ABSPATH . 'wp-admin/includes/plugin.php';
			if (!is_readable($plugin_admin)) {
				return $found;
			}
			require_once $plugin_admin;
		}
		if (!function_exists('get_plugins')) {
			return $found;
		}
		foreach (get_plugins() as $plugin_file => $headers) {
			if (self::is_blocked_plugin($plugin_file, is_array($headers) ? $headers : array())) {
				$found[ $plugin_file ] = isset($headers['Name']) ? (string) $headers['Name'] : $plugin_file;
			}
		}
		return $found;
	}

	/**
	 * Boot guards.
	 *
	 * @return void
	 */
	public static function init() {
		add_action('admin_notices', array(__CLASS__, 'render_admin_notices'));
		add_action('network_admin_notices', array(__CLASS__, 'render_admin_notices'));

		if (!self::is_enabled()) {
			return;
		}

		add_filter('upgrader_source_selection', array(__CLASS__, 'filter_upgrader_source'), 5, 4);
		add_filter('upgrader_pre_download', array(__CLASS__, 'filter_upgrader_pre_download'), 5, 3);
		add_filter('upgrader_package_options', array(__CLASS__, 'filter_upgrader_package_options'), 5);

		add_filter('pre_http_request', array(__CLASS__, 'block_blocked_plugin_http_download'), 5, 3);

		add_action('admin_init', array(__CLASS__, 'block_admin_install_requests'), 0);
		add_action('wp_ajax_install-plugin', array(__CLASS__, 'block_ajax_install_plugin'), 0);
		add_action('wp_ajax_update-plugin', array(__CLASS__, 'block_ajax_install_plugin'), 0);

		add_action('activate_plugin', array(__CLASS__, 'block_activation'), 1, 2);
		add_filter('pre_update_option_active_plugins', array(__CLASS__, 'filter_active_plugins'), 10, 2);
		add_filter('pre_update_site_option_active_sitewide_plugins', array(__CLASS__, 'filter_sitewide_plugins'), 10, 2);

		self::force_deactivate_blocked();
		add_action('init', array(__CLASS__, 'force_deactivate_blocked'), 1);
		add_action('admin_init', array(__CLASS__, 'force_deactivate_blocked'), 1);

		add_filter('rest_pre_dispatch', array(__CLASS__, 'guard_rest_plugins'), 5, 3);

		add_filter('plugin_action_links', array(__CLASS__, 'filter_plugin_action_links'), 20, 4);
		add_filter('network_admin_plugin_action_links', array(__CLASS__, 'filter_plugin_action_links'), 20, 4);
		add_filter('plugins_api', array(__CLASS__, 'filter_plugins_api'), 5, 3);
		add_filter('plugins_api_result', array(__CLASS__, 'filter_plugins_api_result'), 20, 3);
	}

	/**
	 * User-facing restriction message.
	 *
	 * @return string
	 */
	public static function restriction_message() {
		$brand = function_exists('ln_security_brand_name') ? ln_security_brand_name() : 'LaunchNest Security';
		return sprintf(
			/* translators: %s: product name */
			__('%s blocks File Manager plugins because they expose direct filesystem access and are a common attack foothold. Install and activation of File Manager-related plugins is not allowed.', 'launchnest-security'),
			$brand
		);
	}

	/**
	 * Short notice title.
	 *
	 * @return string
	 */
	public static function restriction_title() {
		return __('File Manager plugins are restricted by LaunchNest Security', 'launchnest-security');
	}

	/**
	 * Whether a plugin file/slug looks like a blocked File Manager plugin.
	 *
	 * @param string $plugin_file Plugin basename (folder/file.php) or directory slug.
	 * @param array  $headers     Optional plugin headers.
	 * @return bool
	 */
	public static function is_blocked_plugin($plugin_file, $headers = array()) {
		$plugin_file = str_replace('\\', '/', (string) $plugin_file);
		$slug = self::normalize_slug($plugin_file);

		if ('' === $slug) {
			return false;
		}

		if (0 === strpos($slug, 'launchnest') || false !== strpos($plugin_file, 'wp-security.php')) {
			return false;
		}

		if (in_array($slug, self::allow_slugs(), true)) {
			return false;
		}

		foreach (self::blocked_slugs() as $blocked) {
			if ($slug === $blocked) {
				return true;
			}
		}

		if (self::slug_matches_file_manager($slug) || self::slug_matches_file_manager($plugin_file)) {
			return true;
		}

		$name = isset($headers['Name']) ? (string) $headers['Name'] : '';
		$description = isset($headers['Description']) ? (string) $headers['Description'] : '';
		$author = isset($headers['Author']) ? (string) $headers['Author'] : (isset($headers['AuthorName']) ? (string) $headers['AuthorName'] : '');
		$text_domain = isset($headers['TextDomain']) ? (string) $headers['TextDomain'] : '';

		if (self::text_matches_file_manager_name($name) || self::text_matches_file_manager_name($text_domain)) {
			return true;
		}

		if (self::description_confirms_file_manager($description) && self::name_or_slug_suggests_manager($name, $slug)) {
			return true;
		}

		if (self::author_is_known_file_manager_vendor($author) && self::name_or_slug_suggests_manager($name, $slug)) {
			return true;
		}

		return false;
	}

	/**
	 * Inspect installed plugin headers for a basename.
	 *
	 * @param string $plugin_file Plugin basename.
	 * @return bool
	 */
	public static function is_blocked_installed_plugin($plugin_file) {
		$plugin_file = (string) $plugin_file;
		$headers = array();

		if (function_exists('get_plugin_data') && defined('WP_PLUGIN_DIR')) {
			$path = WP_PLUGIN_DIR . '/' . $plugin_file;
			if (is_readable($path)) {
				$headers = get_plugin_data($path, false, false);
			}
		} elseif (function_exists('get_plugins')) {
			$all = get_plugins();
			if (isset($all[ $plugin_file ]) && is_array($all[ $plugin_file ])) {
				$headers = $all[ $plugin_file ];
			}
		}

		return self::is_blocked_plugin($plugin_file, is_array($headers) ? $headers : array());
	}

	/**
	 * Normalize to a directory slug.
	 *
	 * @param string $plugin_file Basename or slug.
	 * @return string
	 */
	public static function normalize_slug($plugin_file) {
		$plugin_file = trim(str_replace('\\', '/', (string) $plugin_file), '/');
		if ('' === $plugin_file) {
			return '';
		}
		if (false !== strpos($plugin_file, '/')) {
			$parts = explode('/', $plugin_file);
			return strtolower((string) $parts[0]);
		}
		if (preg_match('/\.php$/i', $plugin_file)) {
			return strtolower((string) preg_replace('/\.php$/i', '', $plugin_file));
		}
		return strtolower($plugin_file);
	}

	/**
	 * Whether a package URL/path/slug matches a blocked File Manager plugin.
	 *
	 * @param string $package Package URL or path.
	 * @return bool
	 */
	public static function package_or_slug_is_blocked($package) {
		$package = strtolower(str_replace('\\', '/', (string) $package));
		if ('' === $package) {
			return false;
		}
		if (self::is_blocked_plugin($package)) {
			return true;
		}
		foreach (self::blocked_slugs() as $slug) {
			if (false !== strpos($package, $slug)) {
				if (preg_match('/filebird|download-manager|media-file|file-upload/i', $package)) {
					continue;
				}
				return true;
			}
		}
		if (preg_match('/file[\s_-]*manager|filemanager|filester|(^|\/|-)elfinder($|\/|-)/i', $package)
			&& !preg_match('/filebird|download-manager|media-file|file-upload/i', $package)) {
			return true;
		}
		return false;
	}

	/**
	 * Slug heuristics for file-manager packages.
	 *
	 * @param string $slug Slug or path.
	 * @return bool
	 */
	public static function slug_matches_file_manager($slug) {
		$slug = strtolower(str_replace('\\', '/', (string) $slug));

		$base = self::normalize_slug($slug);
		if (in_array($base, self::allow_slugs(), true)) {
			return false;
		}

		$patterns = array(
			'/file[\s_-]*manager/',
			'/filemanager/',
			'/(^|\/|-)elfinder($|\/|-)/',
			'/(^|\/|-)filester($|\/|-)/',
			'/tiny[\s_-]*file[\s_-]*manager/',
			'/responsive[\s_-]*filemanager/',
		);

		foreach ($patterns as $pattern) {
			if (preg_match($pattern, $slug)) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Plugin Name / text-domain matches.
	 *
	 * @param string $text Name or domain.
	 * @return bool
	 */
	public static function text_matches_file_manager_name($text) {
		$text = trim((string) $text);
		if ('' === $text) {
			return false;
		}

		$patterns = array(
			'/^\s*(wp\s*)?file\s*manager(\s|$|pro|advanced)/i',
			'/advanced\s+file\s*manager/i',
			'/file\s*manager\s+advanced/i',
			'/filester/i',
			'/tiny\s*file\s*manager/i',
			'/elfinder/i',
			'/responsive\s*file\s*manager/i',
			'/bit\s*file\s*manager/i',
			'/ninja\s*file\s*manager/i',
		);

		foreach ($patterns as $pattern) {
			if (preg_match($pattern, $text)) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Description talks about managing server files / elFinder.
	 *
	 * @param string $description Plugin description.
	 * @return bool
	 */
	public static function description_confirms_file_manager($description) {
		$description = strtolower((string) $description);
		if ('' === $description) {
			return false;
		}

		$signals = array(
			'elfinder',
			'file manager',
			'filemanager',
			'manage files and folders',
			'manage your wordpress files',
			'wordpress file system',
			'edit files directly',
			'ftp alternative',
			'online file manager',
			'code editor for files',
		);

		foreach ($signals as $signal) {
			if (false !== strpos($description, $signal)) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Soft name/slug hint used with description/author confirmation.
	 *
	 * @param string $name Plugin name.
	 * @param string $slug Slug.
	 * @return bool
	 */
	public static function name_or_slug_suggests_manager($name, $slug) {
		$hay = strtolower($name . ' ' . $slug);
		return (false !== strpos($hay, 'file') && false !== strpos($hay, 'manager'))
			|| false !== strpos($hay, 'filemanager')
			|| false !== strpos($hay, 'elfinder')
			|| false !== strpos($hay, 'filester');
	}

	/**
	 * Known File Manager plugin vendors.
	 *
	 * @param string $author Author string.
	 * @return bool
	 */
	public static function author_is_known_file_manager_vendor($author) {
		$author = strtolower((string) $author);
		if ('' === $author) {
			return false;
		}
		$vendors = array(
			'mndpsingh287',
			'webdesi9',
			'bit apps',
			'bitpress',
			'file manager',
			'ninjateam',
		);
		foreach ($vendors as $vendor) {
			if (false !== strpos($author, $vendor)) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Abort admin install requests for blocked plugin slugs.
	 *
	 * @return void
	 */
	public static function block_admin_install_requests() {
		if (!is_admin()) {
			return;
		}

		$slug = '';
		if (isset($_REQUEST['slug'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$slug = sanitize_title(wp_unslash((string) $_REQUEST['slug'])); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		} elseif (isset($_REQUEST['plugin'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$slug = self::normalize_slug(wp_unslash((string) $_REQUEST['plugin'])); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}

		$action = isset($_REQUEST['action']) ? sanitize_key(wp_unslash((string) $_REQUEST['action'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$installish = in_array($action, array('install-plugin', 'upload-plugin', 'update-plugin', 'do-plugin-upgrade'), true);

		if (!$installish && !empty($_FILES['pluginzip'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$installish = true;
		}

		if (!$installish) {
			return;
		}

		if ('' !== $slug && self::is_blocked_plugin($slug)) {
			self::flag_notice('install', $slug);
			wp_die(
				esc_html(self::restriction_message()),
				esc_html(self::restriction_title()),
				array(
					'response' => 403,
					'back_link' => true,
				)
			);
		}
	}

	/**
	 * Block AJAX plugin install/update for blocked slugs.
	 *
	 * @return void
	 */
	public static function block_ajax_install_plugin() {
		$slug = isset($_REQUEST['slug']) ? sanitize_title(wp_unslash((string) $_REQUEST['slug'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$plugin = isset($_REQUEST['plugin']) ? self::normalize_slug(wp_unslash((string) $_REQUEST['plugin'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$candidate = '' !== $slug ? $slug : $plugin;
		if ('' === $candidate || !self::is_blocked_plugin($candidate)) {
			return;
		}
		self::flag_notice('install', $candidate);
		wp_send_json_error(
			array(
				'slug' => $candidate,
				'errorCode' => 'ln_file_manager_blocked',
				'errorMessage' => self::restriction_message(),
			)
		);
	}

	/**
	 * Reject plugins_api lookups used to start installs of blocked plugins.
	 *
	 * @param false|object|array $result Previous.
	 * @param string             $action Action.
	 * @param object             $args   Args.
	 * @return false|object|array|WP_Error
	 */
	public static function filter_plugins_api($result, $action, $args) {
		if ('plugin_information' !== $action && 'query_plugins' !== $action) {
			return $result;
		}
		if (is_object($args) && !empty($args->slug) && self::is_blocked_plugin((string) $args->slug)) {
			self::flag_notice('install', (string) $args->slug);
			return new WP_Error(
				'ln_file_manager_blocked',
				self::restriction_message(),
				array('status' => 403)
			);
		}
		return $result;
	}

	/**
	 * Abort upgrader when destination/package options point at a blocked plugin.
	 *
	 * @param array $options Upgrader options.
	 * @return array
	 */
	public static function filter_upgrader_package_options($options) {
		if (!is_array($options)) {
			return $options;
		}
		$hook_extra = isset($options['hook_extra']) && is_array($options['hook_extra']) ? $options['hook_extra'] : array();
		if (isset($hook_extra['type']) && 'plugin' !== $hook_extra['type']) {
			return $options;
		}
		$candidates = array();
		if (!empty($hook_extra['plugin'])) {
			$candidates[] = (string) $hook_extra['plugin'];
		}
		if (!empty($options['package'])) {
			$candidates[] = (string) $options['package'];
		}
		if (!empty($options['destination'])) {
			$candidates[] = basename((string) $options['destination']);
		}
		foreach ($candidates as $candidate) {
			if (self::package_or_slug_is_blocked($candidate)) {
				self::flag_notice('install', $candidate);
				$options['abort_if_destination_exists'] = true;
				add_filter('upgrader_pre_download', array(__CLASS__, 'abort_download_error'), 1, 3);
				break;
			}
		}
		return $options;
	}

	/**
	 * Immediate WP_Error abort for blocked downloads.
	 *
	 * @param bool|WP_Error $reply    Reply.
	 * @param string        $package  Package.
	 * @param WP_Upgrader   $upgrader Upgrader.
	 * @return WP_Error
	 */
	public static function abort_download_error($reply, $package, $upgrader) {
		unset($reply, $package, $upgrader);
		return new WP_Error(
			'ln_file_manager_blocked',
			self::restriction_message(),
			array('status' => 403)
		);
	}

	/**
	 * Block HTTP fetches of blocked plugin ZIPs from wordpress.org mirrors.
	 *
	 * @param false|array|WP_Error $preempt Preempt.
	 * @param array                $args    Args.
	 * @param string               $url     URL.
	 * @return false|array|WP_Error
	 */
	public static function block_blocked_plugin_http_download($preempt, $args, $url) {
		unset($args);
		if (false !== $preempt) {
			return $preempt;
		}
		$url = (string) $url;
		if ('' === $url) {
			return $preempt;
		}
		if (false === stripos($url, 'downloads.wordpress.org/plugin/')) {
			if (!self::package_or_slug_is_blocked($url)) {
				return $preempt;
			}
			self::flag_notice('install', $url);
			return new WP_Error(
				'ln_file_manager_blocked',
				self::restriction_message(),
				array('status' => 403)
			);
		}
		if (preg_match('#downloads\.wordpress\.org/plugin/([a-z0-9\-]+)#i', $url, $m)) {
			$slug = strtolower($m[1]);
			$slug = preg_replace('/\..*$/', '', $slug);
			if (self::is_blocked_plugin($slug)) {
				self::flag_notice('install', $slug);
				return new WP_Error(
					'ln_file_manager_blocked',
					self::restriction_message(),
					array('status' => 403)
				);
			}
		}
		return $preempt;
	}

	/**
	 * Block package selection during plugin install/update.
	 *
	 * @param string|WP_Error $source        Source dir.
	 * @param string          $remote_source Remote source.
	 * @param WP_Upgrader     $upgrader      Upgrader instance.
	 * @param array           $hook_extra    Extra args.
	 * @return string|WP_Error
	 */
	public static function filter_upgrader_source($source, $remote_source, $upgrader, $hook_extra = array()) {
		unset($remote_source);

		if (is_wp_error($source)) {
			return $source;
		}

		$is_plugin = false;
		if (is_array($hook_extra) && isset($hook_extra['type']) && 'plugin' === $hook_extra['type']) {
			$is_plugin = true;
		} elseif (is_object($upgrader) && (is_a($upgrader, 'Plugin_Upgrader') || (isset($upgrader->skin) && is_object($upgrader->skin) && isset($upgrader->skin->options['type']) && 'plugin' === $upgrader->skin->options['type']))) {
			$is_plugin = true;
		}

		if (!$is_plugin) {
			return $source;
		}

		$match = self::inspect_plugin_source_dir((string) $source);
		if ($match) {
			self::flag_notice('install', $match);
			return new WP_Error(
				'ln_file_manager_blocked',
				self::restriction_message(),
				array('status' => 403)
			);
		}

		return $source;
	}

	/**
	 * Early block when the download URL/package clearly names a blocked slug.
	 *
	 * @param bool|WP_Error $reply    Short-circuit value.
	 * @param string        $package  Package URL/path.
	 * @param WP_Upgrader   $upgrader Upgrader.
	 * @return bool|WP_Error
	 */
	public static function filter_upgrader_pre_download($reply, $package, $upgrader) {
		unset($upgrader);

		if (is_wp_error($reply)) {
			return $reply;
		}

		if (self::package_or_slug_is_blocked((string) $package)) {
			self::flag_notice('install', (string) $package);
			return new WP_Error(
				'ln_file_manager_blocked',
				self::restriction_message(),
				array('status' => 403)
			);
		}

		return $reply;
	}

	/**
	 * Abort activation attempts for blocked plugins.
	 *
	 * @param string $plugin       Plugin basename.
	 * @param bool   $network_wide Network-wide flag.
	 * @return void
	 */
	public static function block_activation($plugin, $network_wide = false) {
		unset($network_wide);

		if (!self::is_blocked_installed_plugin($plugin) && !self::is_blocked_plugin($plugin)) {
			return;
		}

		self::flag_notice('activate', $plugin);

		if (defined('WP_CLI') && WP_CLI && class_exists('WP_CLI')) {
			WP_CLI::error(self::restriction_message(), false);
			return;
		}

		wp_die(
			esc_html(self::restriction_message()),
			esc_html(self::restriction_title()),
			array(
				'response' => 403,
				'back_link' => true,
			)
		);
	}

	/**
	 * Strip blocked plugins from the active_plugins option before save.
	 *
	 * @param mixed $plugins New value.
	 * @param mixed $old     Old value.
	 * @return mixed
	 */
	public static function filter_active_plugins($plugins, $old = array()) {
		unset($old);

		if (!is_array($plugins)) {
			return $plugins;
		}

		$clean = array();
		$removed = array();
		foreach ($plugins as $plugin) {
			if (self::is_blocked_installed_plugin($plugin) || self::is_blocked_plugin($plugin)) {
				$removed[] = $plugin;
				continue;
			}
			$clean[] = $plugin;
		}

		if (!empty($removed)) {
			self::flag_notice('activate', implode(', ', $removed));
			set_transient(self::DEACTIVATED_TRANSIENT, $removed, 120);
		}

		return $clean;
	}

	/**
	 * Strip blocked plugins from multisite sitewide active list.
	 *
	 * @param mixed $plugins New value (basename => timestamp).
	 * @param mixed $old     Old value.
	 * @return mixed
	 */
	public static function filter_sitewide_plugins($plugins, $old = array()) {
		unset($old);

		if (!is_array($plugins)) {
			return $plugins;
		}

		$removed = array();
		foreach (array_keys($plugins) as $plugin) {
			if (self::is_blocked_installed_plugin($plugin) || self::is_blocked_plugin($plugin)) {
				$removed[] = $plugin;
				unset($plugins[ $plugin ]);
			}
		}

		if (!empty($removed)) {
			self::flag_notice('activate', implode(', ', $removed));
			set_transient(self::DEACTIVATED_TRANSIENT, $removed, 120);
		}

		return $plugins;
	}

	/**
	 * Deactivate any blocked plugins that are currently active.
	 *
	 * @return void
	 */
	public static function force_deactivate_blocked() {
		if (!function_exists('get_plugins') || !function_exists('is_plugin_active') || !function_exists('deactivate_plugins')) {
			return;
		}

		static $ran = false;
		if ($ran) {
			return;
		}
		$ran = true;

		$blocked_active = array();
		$all = get_plugins();
		foreach (array_keys($all) as $plugin_file) {
			$headers = isset($all[ $plugin_file ]) && is_array($all[ $plugin_file ]) ? $all[ $plugin_file ] : array();
			if (!self::is_blocked_plugin($plugin_file, $headers)) {
				continue;
			}
			$active = is_plugin_active($plugin_file);
			$network_active = function_exists('is_plugin_active_for_network') && is_plugin_active_for_network($plugin_file);
			if ($active || $network_active) {
				$blocked_active[] = $plugin_file;
			}
		}

		if (empty($blocked_active)) {
			return;
		}

		deactivate_plugins($blocked_active, true, is_multisite() && is_network_admin());
		if (is_multisite()) {
			deactivate_plugins($blocked_active, true, true);
		}

		set_transient(self::DEACTIVATED_TRANSIENT, $blocked_active, 300);
		self::flag_notice('deactivate', implode(', ', $blocked_active));
	}

	/**
	 * Block REST /wp/v2/plugins install and activate for File Manager plugins.
	 *
	 * @param mixed           $result  Prior result.
	 * @param WP_REST_Server  $server  Server.
	 * @param WP_REST_Request $request Request.
	 * @return mixed
	 */
	public static function guard_rest_plugins($result, $server, $request) {
		unset($server);

		if (!is_object($request) || !method_exists($request, 'get_route')) {
			return $result;
		}

		$route = (string) $request->get_route();
		if (0 !== strpos($route, '/wp/v2/plugins')) {
			return $result;
		}

		$method = method_exists($request, 'get_method') ? strtoupper((string) $request->get_method()) : '';
		$slug = '';
		$plugin = '';

		if (method_exists($request, 'get_param')) {
			$slug = (string) $request->get_param('slug');
			$plugin = (string) $request->get_param('plugin');
		}

		$candidates = array_filter(array($slug, $plugin, trim(str_replace('/wp/v2/plugins/', '', $route), '/')));

		if (!in_array($method, array('POST', 'PUT', 'PATCH'), true)) {
			return $result;
		}

		foreach ($candidates as $candidate) {
			$candidate = rawurldecode((string) $candidate);
			if (self::is_blocked_plugin($candidate) || self::is_blocked_installed_plugin($candidate)) {
				self::flag_notice('activate', $candidate);
				return new WP_Error(
					'ln_file_manager_blocked',
					self::restriction_message(),
					array('status' => 403)
				);
			}
		}

		return $result;
	}

	/**
	 * Remove Activate links for blocked plugins.
	 *
	 * @param array  $actions     Action links.
	 * @param string $plugin_file Plugin basename.
	 * @param array  $plugin_data Headers.
	 * @param string $context     Context.
	 * @return array
	 */
	public static function filter_plugin_action_links($actions, $plugin_file, $plugin_data = array(), $context = '') {
		unset($context);

		if (!is_array($actions)) {
			return $actions;
		}

		$headers = is_array($plugin_data) ? $plugin_data : array();
		if (!self::is_blocked_plugin($plugin_file, $headers)) {
			return $actions;
		}

		unset($actions['activate'], $actions['edit']);
		$actions['ln_file_manager_blocked'] = '<span style="color:#b32d2e;">' . esc_html__('Blocked by LaunchNest Security', 'launchnest-security') . '</span>';
		return $actions;
	}

	/**
	 * Soft-hide File Manager plugins from Add Plugins search results.
	 *
	 * @param object|WP_Error $result API result.
	 * @param string          $action Action.
	 * @param object          $args   Args.
	 * @return object|WP_Error
	 */
	public static function filter_plugins_api_result($result, $action, $args) {
		unset($args);

		if ('query_plugins' !== $action || is_wp_error($result) || !is_object($result) || empty($result->plugins) || !is_array($result->plugins)) {
			return $result;
		}

		$filtered = array();
		foreach ($result->plugins as $plugin) {
			$plugin_arr = (array) $plugin;
			$slug = isset($plugin_arr['slug']) ? (string) $plugin_arr['slug'] : '';
			$name = isset($plugin_arr['name']) ? (string) $plugin_arr['name'] : '';
			$description = '';
			if (isset($plugin_arr['short_description'])) {
				$description = (string) $plugin_arr['short_description'];
			} elseif (isset($plugin_arr['description'])) {
				$description = wp_strip_all_tags((string) $plugin_arr['description']);
			}

			if (self::is_blocked_plugin($slug, array(
				'Name' => $name,
				'Description' => $description,
				'TextDomain' => $slug,
			))) {
				continue;
			}
			$filtered[] = $plugin;
		}

		$result->plugins = $filtered;
		if (isset($result->info) && is_array($result->info) && isset($result->info['results'])) {
			$result->info['results'] = count($filtered);
		}

		return $result;
	}

	/**
	 * Admin notices for blocked install/activate attempts.
	 *
	 * @return void
	 */
	public static function render_admin_notices() {
		if (!current_user_can(apply_filters('ln_management_permission', 'manage_options'))) {
			return;
		}

		$notice = get_transient(self::NOTICE_TRANSIENT);
		if (is_array($notice) && !empty($notice['message'])) {
			delete_transient(self::NOTICE_TRANSIENT);
			printf(
				'<div class="notice notice-error is-dismissible"><p><strong>%s</strong></p><p>%s</p></div>',
				esc_html(self::restriction_title()),
				esc_html((string) $notice['message'])
			);
		}

		$deactivated = get_transient(self::DEACTIVATED_TRANSIENT);
		if (is_array($deactivated) && !empty($deactivated)) {
			delete_transient(self::DEACTIVATED_TRANSIENT);
			printf(
				'<div class="notice notice-warning is-dismissible"><p><strong>%s</strong></p><p>%s</p><p>%s</p></div>',
				esc_html(self::restriction_title()),
				esc_html(self::restriction_message()),
				esc_html(
					sprintf(
						/* translators: %s: comma-separated plugin basenames */
						__('LaunchNest Security deactivated: %s', 'launchnest-security'),
						implode(', ', array_map('strval', $deactivated))
					)
				)
			);
		}

		$screen = function_exists('get_current_screen') ? get_current_screen() : null;
		if ($screen && is_object($screen) && isset($screen->id) && (false !== strpos((string) $screen->id, 'plugins'))) {
			static $info_shown = false;
			if (!$info_shown && !is_array($notice) && empty($deactivated) && self::is_enabled()) {
				$info_shown = true;
				printf(
					'<div class="notice notice-info is-dismissible"><p><strong>%s</strong> — %s</p></div>',
					esc_html(self::restriction_title()),
					esc_html__('Installation and activation of File Manager-related plugins is blocked to protect this site.', 'launchnest-security')
				);
			}
		}
	}

	/**
	 * Store a transient notice for the next admin page load.
	 *
	 * @param string $context Context key.
	 * @param string $detail  Optional detail.
	 * @return void
	 */
	private static function flag_notice($context, $detail = '') {
		unset($context);
		set_transient(
			self::NOTICE_TRANSIENT,
			array(
				'message' => self::restriction_message() . ($detail ? ' (' . sanitize_text_field((string) $detail) . ')' : ''),
			),
			120
		);
	}

	/**
	 * Normalize a list of slugs.
	 *
	 * @param mixed $list Raw list.
	 * @return string[]
	 */
	private static function normalize_slug_list($list) {
		if (!is_array($list)) {
			$list = array();
		}
		$out = array();
		foreach ($list as $item) {
			$slug = self::normalize_slug(sanitize_title((string) $item));
			if ('' !== $slug) {
				$out[] = $slug;
			}
		}
		return array_values(array_unique($out));
	}

	/**
	 * Parse textarea of slugs (one per line or comma-separated).
	 *
	 * @param string $text Raw textarea.
	 * @return string[]
	 */
	private static function parse_slug_textarea($text) {
		$text = str_replace(array("\r\n", "\r"), "\n", (string) $text);
		$parts = preg_split('/[\n,]+/', $text);
		if (!is_array($parts)) {
			return array();
		}
		return self::normalize_slug_list($parts);
	}

	/**
	 * Inspect an extracted plugin source directory for File Manager signals.
	 *
	 * @param string $source Source directory.
	 * @return string|false Matching identity or false.
	 */
	private static function inspect_plugin_source_dir($source) {
		$source = trailingslashit(str_replace('\\', '/', (string) $source));
		if ('' === $source || !is_dir($source)) {
			return false;
		}

		$dir_name = strtolower(basename(untrailingslashit($source)));
		if (self::is_blocked_plugin($dir_name)) {
			return $dir_name;
		}

		$files = self::list_php_files($source, 2);
		foreach ($files as $rel => $abs) {
			$headers = self::read_plugin_headers($abs);
			$identity = $dir_name . '/' . $rel;
			if (self::is_blocked_plugin($identity, $headers) || self::is_blocked_plugin($rel, $headers)) {
				return !empty($headers['Name']) ? (string) $headers['Name'] : $identity;
			}

			$sample = @file_get_contents($abs, false, null, 0, 8192); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			if (is_string($sample) && preg_match('/elfinder|file[\s_-]*manager\s+connector|wp_file_manager/i', $sample)) {
				$name = !empty($headers['Name']) ? (string) $headers['Name'] : $identity;
				if (self::name_or_slug_suggests_manager($name, $dir_name) || self::text_matches_file_manager_name($name) || self::slug_matches_file_manager($dir_name)) {
					return $name;
				}
			}
		}

		return false;
	}

	/**
	 * List PHP files under a directory (shallow).
	 *
	 * @param string $dir   Absolute dir.
	 * @param int    $depth Max depth.
	 * @return array Rel path => abs path.
	 */
	private static function list_php_files($dir, $depth = 2) {
		$out = array();
		$dir = trailingslashit($dir);
		if (!is_dir($dir)) {
			return $out;
		}

		try {
			$iterator = new RecursiveIteratorIterator(
				new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)
			);
			$iterator->setMaxDepth(max(0, (int) $depth));
			foreach ($iterator as $file) {
				if (!$file->isFile()) {
					continue;
				}
				$name = $file->getFilename();
				if (!preg_match('/\.php$/i', $name)) {
					continue;
				}
				$abs = $file->getPathname();
				$rel = ltrim(str_replace('\\', '/', substr($abs, strlen($dir))), '/');
				$out[ $rel ] = $abs;
				if (count($out) >= 40) {
					break;
				}
			}
		} catch (Exception $e) {
			return $out;
		}

		return $out;
	}

	/**
	 * Minimal plugin header reader.
	 *
	 * @param string $file Absolute PHP file.
	 * @return array
	 */
	private static function read_plugin_headers($file) {
		if (function_exists('get_plugin_data')) {
			$data = get_plugin_data($file, false, false);
			if (is_array($data)) {
				return $data;
			}
		}

		$contents = @file_get_contents($file, false, null, 0, 8192); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		if (!is_string($contents)) {
			return array();
		}

		$headers = array(
			'Name' => '',
			'Description' => '',
			'Author' => '',
			'TextDomain' => '',
		);
		$map = array(
			'Name' => 'Plugin Name',
			'Description' => 'Description',
			'Author' => 'Author',
			'TextDomain' => 'Text Domain',
		);
		foreach ($map as $key => $label) {
			if (preg_match('/^[ \t\/*#@]*' . preg_quote($label, '/') . ':\s*(.+)$/mi', $contents, $m)) {
				$headers[ $key ] = trim($m[1]);
			}
		}
		return $headers;
	}
}
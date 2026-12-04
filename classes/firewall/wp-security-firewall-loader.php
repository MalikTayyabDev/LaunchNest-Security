<?php
namespace LN\Firewall;

if (!defined('LN_FIREWALL_DIR')) {
	header('HTTP/1.1 403 Forbidden');
	exit();
}


/**
 * Loads and executes our firewall
 */
class Loader {

	/**
	 * Reference to itself
	 *
	 * @var Loader
	 */
	protected static $instance = null;

	/**
	 * The directory where the firewall saves and loads its data
	 *
	 * @var string
	 */
	public static $workspace = '';

	/**
	 * Loads and builds all the necessary files
	 *
	 * @return void
	 */
	public function load_firewall() {

		try {

			/**
			 * The preloader file should not be directly accessed.
			 * It should only be loaded via the bootstrap file or in a WordPress context
			 */
			if ($this->is_preloader_directly_accessed()) return;
			
			$this->init();

			global $ln_firewall_constants;
			if ($ln_firewall_constants->LN_NO_FIREWALL) return;
	
			//Allow list for bypassing PHP rules
			if (Allow_List::is_ip_allowed()) return;

			$families = new Family_Collection(Family_Builder::get_families());

			foreach (Rule_Builder::get_active_rule() as $rule) {
				$families->add_rule_to_member($rule);
			}
			
			foreach ($families->get_family() as $member) {
				$member->apply_all();
			}
			
		} catch (\Exception $e) {
			$this->log_message($e->getMessage());
		} catch (\Error $e) { // phpcs:ignore PHPCompatibility.Classes.NewClasses.errorFound -- this won't run on PHP 5.6 so we still want to catch it on other versions
			$this->log_message($e->getMessage());
		}
	}

	/**
	 * Performs general initialisation
	 *
	 * @return void
	 */
	public function init() {

		$this->init_includes();

		// Retry-safe: bootstrap may have already attempted and failed before WP was ready.
		if (!isset($GLOBALS['ln_firewall_config'])) {
			$this->init_services();
		}

		if (!isset($GLOBALS['ln_firewall_audit_events_booted'])) {
			new Audit_Events();
			$GLOBALS['ln_firewall_audit_events_booted'] = true;
		}
	}

	/**
	 * Detects whether the preloader file (wp-security-firewall.php) was directly accessed
	 *
	 * @return boolean
	 */
	public function is_preloader_directly_accessed() {
		return (1 === preg_match('/wp-security-firewall\.php$/', get_included_files()[0]));
	}

	/**
	 * Log our error messages
	 *
	 * @param string $message
	 * @return void
	 */
	private function log_message($message) {
		global $ln_firewall_debug_log;

		if (!isset($ln_firewall_debug_log)) return;

		$ln_firewall_debug_log->log("Firewall: {$message}", Debug_Log::LEVEL_FAILURE);
	}

	/**
	 * Initialises our services
	 *
	 * @return void
	 */
	private function init_services() {

		$GLOBALS['ln_firewall_debug_log'] = new Debug_Log();

		self::$workspace = $this->get_firewall_workspace();
		
		if (empty(self::$workspace)) {
			throw new \Exception('unable to locate workspace.');
		}

		$GLOBALS['ln_firewall_config'] = new Config(self::$workspace . 'settings.php');
		$GLOBALS['ln_firewall_constants'] = new Constants();
		$GLOBALS['ln_firewall_audit_log'] = new Audit_Log();
		Allow_List::set_path(self::$workspace.'allowlist.php');

		$GLOBALS['ln_firewall_session'] = Session_Storage_Factory::create(Session_Storage_Type::get());
	}

	 /**
	  * Get our workspace directory, i.e., where we save and load data to and from.
	  *
	  * @return string
	  */
	private function get_firewall_workspace() {
		// Prefer LaunchNest key; fall back to pre-rename AIOS bootstrap globals.
		$candidates = array(
			'ln_firewall_rules_path',
			'aios_firewall_rules_path',
			'aiowps_firewall_rules_path',
		);

		foreach ($candidates as $key) {
			if (!empty($GLOBALS[$key]) && is_string($GLOBALS[$key])) {
				$workspace = $GLOBALS[$key];
				$GLOBALS['ln_firewall_rules_path'] = $workspace;
				return $workspace;
			}
		}

		if (Context::wordpress_safe() && class_exists('\LN_Security_Utility_Firewall')) {
			$workspace = \LN_Security_Utility_Firewall::get_firewall_rules_path();
			if (!empty($workspace)) {
				$GLOBALS['ln_firewall_rules_path'] = $workspace;
			}
			return $workspace;
		}

		return '';
	}

	/**
	 * Registers the autoloader
	 *
	 * @return void
	 */
	private function init_includes() {
	
		spl_autoload_register(function($class) {
			if (0 === strpos($class, "LN\\Firewall\\")) { //only autoload the firewall's files

				$relative_classname = substr($class, strlen("LN\\Firewall\\"), strlen($class)-1);
							
				$classname = str_replace('_', '-', strtolower($relative_classname));
							
				$file = "wp-security-firewall-{$classname}.php";
				$rule = "{$classname}.php";
				
				$paths = array(
					LN_FIREWALL_DIR."/{$file}",
					LN_FIREWALL_DIR."/family/{$file}",
					LN_FIREWALL_DIR."/rule/{$file}",
					LN_FIREWALL_DIR."/rule/actions/{$classname}.php",
					LN_FIREWALL_DIR."/rule/rules/{$rule}",
					LN_FIREWALL_DIR."/rule/rules/6g/{$rule}",
					LN_FIREWALL_DIR."/rule/rules/bruteforce/{$rule}",
					LN_FIREWALL_DIR."/rule/rules/blacklist/{$rule}",
					LN_FIREWALL_DIR."/rule/rules/general/{$rule}",
					LN_FIREWALL_DIR."/rule/rules/bots/{$rule}",
					LN_FIREWALL_DIR."/libs/{$file}",
					LN_FIREWALL_DIR."/libs/traits/{$classname}.php",
					LN_FIREWALL_DIR."/session/{$file}",
				);

				clearstatcache();
				foreach ($paths as $path) {
					if (file_exists($path)) {
						include_once($path);
						break;
					}
				}
			}
		});
		
		// Manually include needed files
		$classes_dir = dirname(LN_FIREWALL_DIR);

		$manual_files = array(
			$classes_dir.'/wp-security-firewall-resource-unavailable.php',
			$classes_dir.'/wp-security-firewall-resource.php',
			$classes_dir.'/wp-security-helper.php',
		);

		foreach ($manual_files as $file) {
			clearstatcache();
			if (file_exists($file)) include_once $file;
		}

		if (Context::wordpress_safe()) {
			include_once("{$classes_dir}/wp-security-utility-file.php");
		}
	}

	/**
	 * Gets or creates an instance of this object
	 *
	 * @return Loader
	 */
	public static function get_instance() {

		if (null === self::$instance) {
			return new self();
		}

		return self::$instance;
	}

}

// Old auto_prepend / cached stubs may still call AIOWPS\Firewall\Loader after a rename deploy.
if (!class_exists('AIOWPS\\Firewall\\Loader', false)) {
	class_alias(__NAMESPACE__ . '\\Loader', 'AIOWPS\\Firewall\\Loader');
}

<?php
// phpcs:disable WordPress.WP.AlternativeFunctions -- WP isn't loaded here. WP API is unavailable
namespace LN\Firewall;

/**
 * Gives us access to our firewall's config
 */
class Config {

	use File_Prefix_Trait;

	/**
	 * The path to our config file
	 *
	 * @var string
	 */
	protected $path;

	/**
	 * Constructs object
	 *
	 * @param string $path
	 */
	public function __construct($path) {
		$this->path = $path;
		$this->init_file();
	}

	/**
	 * Initialise the file if it doesn't exist
	 *
	 * @return void
	 */
	private function init_file() {
		clearstatcache();
		if (!file_exists($this->path)) {
			
			$dir = dirname($this->path);
			if (!file_exists($dir)) Utility::wp_mkdir_p($dir);

			file_put_contents($this->path, self::get_file_content_prefix() . json_encode(array()));
		}
	}

	/**
	 * Update the config file with the new prefix whenever the prefix changes.
	 *
	 * @return void
	 */
	public function update_prefix() {

		$valid_prefix   = self::get_file_content_prefix();
		$current_prefix = file_get_contents($this->path, false, null, 0, strlen($valid_prefix));

		if ($current_prefix === $valid_prefix) return; // prefix is valid

		$contents = file_get_contents($this->path);

		$matches = array();
		if (preg_match('/\{.*\}/', $contents, $matches)) {
			//update settings
			file_put_contents($this->path, $valid_prefix . $matches[0]);
		} else {
			//reset settings
			file_put_contents($this->path, $valid_prefix . json_encode(array()));
		}
	}

	/**
	 * Gets the value from the config array
	 *
	 * @param string $key
	 * @return mixed|null
	 */
	public function get_value($key) {

		$contents = $this->get_contents();

		if (null === $contents) {
			return null;
		}

		if (is_array($contents) && !array_key_exists($key, $contents) && is_string($key) && 0 === strpos($key, 'ln_')) {
			// Pre-migration firewall settings may still use legacy prefixes.
			$legacy_aiowps = 'aiowps_' . substr($key, 3);
			$legacy_aios = 'aios_' . substr($key, 3);
			if (array_key_exists($legacy_aiowps, $contents)) {
				return $contents[$legacy_aiowps];
			}
			if (array_key_exists($legacy_aios, $contents)) {
				return $contents[$legacy_aios];
			}
		}

		if (!isset($contents[$key])) {
			return null;
		}

		return $contents[$key];
	}

	/**
	 * Sets a value in our config array
	 *
	 * @param string $key
	 * @param mixed  $value
	 * @return boolean
	 */
	public function set_value($key, $value) {

		$contents = $this->get_contents();

		if (null === $contents) {
			return false;
		}

		$contents[$key] = $value;

		return (false !== file_put_contents($this->path, self::get_file_content_prefix() . json_encode($contents), LOCK_EX));
	}

	/**
	 * Loads the config array from file
	 *
	 * @return string
	 */
	public function get_contents() {

		clearstatcache();
		if (!file_exists($this->path)) $this->init_file();

		// __COMPILER_HALT_OFFSET__ doesn't define in a few PHP versions. It's a PHP bug.
		// https://bugs.php.net/bug.php?id=70164
		$raw = file_get_contents($this->path);

		if (false === $raw) {
			return null;
		}

		$contents = self::strip_file_prefix($raw);

		if (empty($contents)) {
			return array();
		}

		$decoded = json_decode($contents, true);
		return is_array($decoded) ? $decoded : null;
	}

	/**
	 * Sets entire firewall config from array.
	 *
	 * @param Array $contents
	 *
	 * @return Boolean
	 */
	public function set_contents($contents) {

		if (null === $contents) {
			return false;
		}

		return (false !== file_put_contents($this->path, self::get_file_content_prefix() . json_encode($contents), LOCK_EX));
	}

	/**
	 * Returns the path
	 *
	 * @return string
	 */
	public function __toString() {
		return $this->path;
	}

}

// phpcs:enable WordPress.WP.AlternativeFunctions -- WP isn't loaded here. WP API is unavailable

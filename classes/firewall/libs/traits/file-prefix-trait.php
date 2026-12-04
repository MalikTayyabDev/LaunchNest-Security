<?php
namespace LN\Firewall;

trait File_Prefix_Trait {

	/**
	 * Get the file's prefix content. N.B. Some code assumes that this doesn't change, so review all consumers of this method before changing its output.
	 *
	 * @return string
	 */
	public static function get_file_content_prefix() {
		$prefix  = "<?php __halt_compiler();\n";
		$prefix .= "/**\n";
		$prefix .= " * This file was created by LaunchNest Security plugin.\n";
		$prefix .= self::get_prefix_description();
		$prefix .= " */\n";
		return $prefix;
	}

	/**
	 * Returns the description of the file
	 * You can override this method for each file that needs a file prefix in order to give it its own description
	 *
	 * @return string
	 */
	public static function get_prefix_description() {
		return " * The file is required for storing and retrieving your firewall's settings.\n";
	}

	/**
	 * Strip the halt_compiler + docblock prefix from a firewall data file.
	 * Accepts current LaunchNest prefixes and legacy AIOS/brand variants of different lengths.
	 *
	 * @param string $raw Full file contents.
	 * @return string Payload after the prefix, or original string if no prefix matched.
	 */
	public static function strip_file_prefix($raw) {
		if (!is_string($raw) || '' === $raw) {
			return $raw;
		}

		$prefix = self::get_file_content_prefix();
		if (0 === strpos($raw, $prefix)) {
			return substr($raw, strlen($prefix));
		}

		// Legacy AIOS / alternate branded prefixes share the same halt_compiler + docblock shape.
		if (preg_match('/^<\?php\s+__halt_compiler\s*\(\s*\)\s*;\s*\/\*\*.*?\*\/\s*/s', $raw, $matches)) {
			return substr($raw, strlen($matches[0]));
		}

		return $raw;
	}

}

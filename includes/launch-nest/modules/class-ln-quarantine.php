<?php
/**
 * File quarantine and restore.
 *
 * @package LaunchNest_Security
 */

if (!defined('ABSPATH')) {
	exit;
}

class LN_Quarantine {

	const OPTION_ITEMS = 'ln_security_quarantine_items';

	/**
	 * Quarantine directory path.
	 *
	 * @return string
	 */
	public static function dir() {
		$upload = wp_upload_dir();
		$dir = trailingslashit($upload['basedir']) . 'ln-quarantine';
		if (!is_dir($dir)) {
			wp_mkdir_p($dir);
			file_put_contents($dir . '/index.html', ''); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			file_put_contents($dir . '/.htaccess', "Deny from all\n"); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}
		return $dir;
	}

	/**
	 * Stored quarantine metadata.
	 *
	 * @return array
	 */
	public static function get_items() {
		$items = get_option(self::OPTION_ITEMS, array());
		return is_array($items) ? $items : array();
	}

	/**
	 * Quarantine a relative or absolute file path.
	 *
	 * @param string $path File path.
	 * @param string $reason Reason text.
	 * @return array|\WP_Error
	 */
	public static function quarantine_file($path, $reason = '') {
		$absolute = self::resolve_path($path);
		if (is_wp_error($absolute)) {
			return $absolute;
		}

		if (!is_file($absolute) || !is_readable($absolute)) {
			return new WP_Error('ln_missing', __('File not found or unreadable.', 'launchnest-security'));
		}

		// Never quarantine LaunchNest/core essentials casually outside content dirs.
		$normalized = wp_normalize_path($absolute);
		$content = wp_normalize_path(WP_CONTENT_DIR);
		if (0 !== strpos($normalized, $content)) {
			return new WP_Error('ln_outside', __('Only files under wp-content can be quarantined.', 'launchnest-security'));
		}

		$id = uniqid('q_', true);
		$dest = trailingslashit(self::dir()) . $id . '.quarantined';
		$copied = @copy($absolute, $dest); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if (!$copied) {
			return new WP_Error('ln_copy_failed', __('Could not copy file into quarantine.', 'launchnest-security'));
		}

		$removed = @unlink($absolute); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.unlink_unlink
		if (!$removed) {
			@unlink($dest); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.unlink_unlink
			return new WP_Error('ln_delete_failed', __('Could not remove original file after quarantine copy.', 'launchnest-security'));
		}

		$item = array(
			'id' => $id,
			'original' => $normalized,
			'relative' => ltrim(str_replace($content, '', $normalized), '/'),
			'quarantine_path' => wp_normalize_path($dest),
			'reason' => $reason ? $reason : 'Manual quarantine',
			'time' => current_time('mysql'),
		);

		$items = self::get_items();
		array_unshift($items, $item);
		update_option(self::OPTION_ITEMS, $items, false);

		LN_Security_Alerts::record(
			'warning',
			'File quarantined',
			$item['relative'] . ' — ' . $item['reason'],
			'Restore from Quarantine if this was a false positive, or delete permanently after confirmation.'
		);

		return $item;
	}

	/**
	 * Restore a quarantined file.
	 *
	 * @param string $id Quarantine id.
	 * @return true|\WP_Error
	 */
	public static function restore($id) {
		$items = self::get_items();
		$match = null;
		foreach ($items as $index => $item) {
			if (isset($item['id']) && $item['id'] === $id) {
				$match = $item;
				$match_index = $index;
				break;
			}
		}

		if (!$match) {
			return new WP_Error('ln_not_found', __('Quarantine item not found.', 'launchnest-security'));
		}

		$dest_dir = dirname($match['original']);
		if (!is_dir($dest_dir)) {
			wp_mkdir_p($dest_dir);
		}

		if (!@copy($match['quarantine_path'], $match['original'])) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			return new WP_Error('ln_restore_failed', __('Could not restore quarantined file.', 'launchnest-security'));
		}

		@unlink($match['quarantine_path']); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.unlink_unlink
		unset($items[$match_index]);
		update_option(self::OPTION_ITEMS, array_values($items), false);

		LN_Security_Alerts::record(
			'info',
			'Quarantined file restored',
			$match['relative'] . ' was restored to its original location.',
			'Re-scan the site to confirm the restored file is clean.'
		);

		return true;
	}

	/**
	 * Permanently delete a quarantine item.
	 *
	 * @param string $id Quarantine id.
	 * @return true|\WP_Error
	 */
	public static function delete_permanent($id) {
		$items = self::get_items();
		foreach ($items as $index => $item) {
			if (isset($item['id']) && $item['id'] === $id) {
				if (!empty($item['quarantine_path']) && file_exists($item['quarantine_path'])) {
					@unlink($item['quarantine_path']); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.unlink_unlink
				}
				unset($items[$index]);
				update_option(self::OPTION_ITEMS, array_values($items), false);
				return true;
			}
		}
		return new WP_Error('ln_not_found', __('Quarantine item not found.', 'launchnest-security'));
	}

	/**
	 * Resolve and validate path.
	 *
	 * @param string $path Path.
	 * @return string|\WP_Error
	 */
	private static function resolve_path($path) {
		$path = wp_normalize_path(trim($path));
		if ('' === $path) {
			return new WP_Error('ln_empty', __('No file path provided.', 'launchnest-security'));
		}

		if (class_exists('LN_WP_Paths')) {
			$absolute = LN_WP_Paths::resolve($path);
			$real = realpath($absolute);
			return wp_normalize_path(false !== $real ? $real : $absolute);
		}

		if (0 !== strpos($path, '/')) {
			$path = trailingslashit(wp_normalize_path(ABSPATH)) . ltrim($path, '/');
		}

		$real = realpath($path);
		if (false === $real) {
			// realpath fails if already deleted; keep normalized candidate for quarantine of existing files.
			$real = $path;
		}

		return wp_normalize_path($real);
	}
}

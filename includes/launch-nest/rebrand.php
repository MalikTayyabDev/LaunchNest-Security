<?php
/**
 * Runtime leftover string polish for any old product phrases still in translations.
 *
 * @package LaunchNest_Security
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Map legacy product phrases to LaunchNest branding.
 *
 * @param string $text Text.
 * @return string
 */
function ln_security_rebrand_text($text) {
	if (!is_string($text) || '' === $text) {
		return $text;
	}

	$replacements = array(
		'All-In-One Security (AIOS) – Security and Firewall' => 'LaunchNest Security – Firewall & Advanced Protection',
		'All-In-One Security (AIOS)' => 'LaunchNest Security',
		'All-In-One Security Premium' => 'LaunchNest Security',
		'All In One Security & Firewall' => 'LaunchNest Security',
		'All In One WP Security' => 'LaunchNest Security',
		'All-In-One Security' => 'LaunchNest Security',
		'All In One Security' => 'LaunchNest Security',
		'All-in-One Security' => 'LaunchNest Security',
		'AIOS Premium' => 'LaunchNest Security',
		'AIOS plugin' => 'LaunchNest Security plugin',
		'AIOS' => 'LaunchNest',
		'TeamUpdraft' => 'LaunchNest',
		'teamupdraft.com/all-in-one-security' => 'github.com/MalikTayyabDev/LaunchNest-Security',
		'teamupdraft.com' => 'github.com/MalikTayyabDev/LaunchNest-Security',
		'www.teamupdraft.com' => 'github.com/MalikTayyabDev/LaunchNest-Security',
		'aiosplugin.com' => 'github.com/MalikTayyabDev/LaunchNest-Security',
		'UpdraftCentral' => 'remote management',
		'Premium feature' => 'Advanced feature',
		'Upgrade to Premium' => 'Open LaunchNest',
	);

	return strtr($text, $replacements);
}

/**
 * gettext filter.
 *
 * @param string $translation Translation.
 * @param string $text Original.
 * @param string $domain Domain.
 * @return string
 */
function ln_security_rebrand_gettext($translation, $text, $domain) {
	unset($text);
	if ('launchnest-security' !== $domain && 'all-in-one-wp-security-and-firewall' !== $domain) {
		return $translation;
	}
	return ln_security_rebrand_text($translation);
}
add_filter('gettext', 'ln_security_rebrand_gettext', 20, 3);

/**
 * gettext_with_context filter.
 *
 * @param string $translation Translation.
 * @param string $text Original.
 * @param string $context Context.
 * @param string $domain Domain.
 * @return string
 */
function ln_security_rebrand_gettext_with_context($translation, $text, $context, $domain) {
	unset($text, $context);
	if ('launchnest-security' !== $domain && 'all-in-one-wp-security-and-firewall' !== $domain) {
		return $translation;
	}
	return ln_security_rebrand_text($translation);
}
add_filter('gettext_with_context', 'ln_security_rebrand_gettext_with_context', 20, 4);

/**
 * ngettext filter.
 *
 * @param string $translation Translation.
 * @param string $single Single.
 * @param string $plural Plural.
 * @param int    $number Number.
 * @param string $domain Domain.
 * @return string
 */
function ln_security_rebrand_ngettext($translation, $single, $plural, $number, $domain) {
	unset($single, $plural, $number);
	if ('launchnest-security' !== $domain && 'all-in-one-wp-security-and-firewall' !== $domain) {
		return $translation;
	}
	return ln_security_rebrand_text($translation);
}
add_filter('ngettext', 'ln_security_rebrand_ngettext', 20, 5);

/**
 * Plugin row meta cleanup.
 *
 * @param array  $links Links.
 * @param string $file Plugin file.
 * @return array
 */
function ln_security_plugin_row_meta($links, $file) {
	if (defined('LN_SECURITY_PLUGIN_SLUG') && LN_SECURITY_PLUGIN_SLUG === $file) {
		$clean = array();
		foreach ((array) $links as $link) {
			if (!is_string($link)) {
				continue;
			}
			if (false !== stripos($link, 'teamupdraft') || false !== stripos($link, 'aiosplugin') || false !== stripos($link, 'wordpress.org/plugins/all-in-one')) {
				continue;
			}
			$clean[] = $link;
		}
		return $clean;
	}
	return $links;
}
add_filter('plugin_row_meta', 'ln_security_plugin_row_meta', 20, 2);

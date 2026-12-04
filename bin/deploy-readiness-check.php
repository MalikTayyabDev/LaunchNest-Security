<?php
/**
 * Offline deploy readiness checks for LaunchNest Security.
 * Run: php bin/deploy-readiness-check.php
 */

$root = dirname(__DIR__);
$fail = 0;
$pass = 0;

function ln_check($ok, $label, $detail = '') {
	global $fail, $pass;
	if ($ok) {
		$pass++;
		echo "[PASS] {$label}" . ($detail !== '' ? " — {$detail}" : '') . PHP_EOL;
	} else {
		$fail++;
		echo "[FAIL] {$label}" . ($detail !== '' ? " — {$detail}" : '') . PHP_EOL;
	}
}

$main = $root . '/wp-security.php';
ln_check(is_readable($main), 'Main plugin file readable');

$headers = is_readable($main) ? file_get_contents($main) : '';
ln_check((bool) preg_match('/Plugin Name:\s*LaunchNest Security/i', $headers), 'Plugin Name is LaunchNest Security');
ln_check((bool) preg_match('/Text Domain:\s*launchnest-security/', $headers), 'Text Domain is launchnest-security');
ln_check((bool) preg_match('/Requires PHP:\s*7\.4/', $headers), 'Requires PHP 7.4+');
ln_check((bool) preg_match('/Version:\s*(\d+\.\d+\.\d+)/', $headers, $vm), 'Version header present', isset($vm[1]) ? $vm[1] : '');

$core = $root . '/wp-security-core.php';
$core_src = is_readable($core) ? file_get_contents($core) : '';
ln_check((bool) preg_match("/public \\\$version = '([^']+)'/", $core_src, $cm), 'Core version property exists', isset($cm[1]) ? $cm[1] : '');
if (!empty($cm[1]) && !empty($vm[1])) {
	ln_check($cm[1] === $vm[1], 'Header version matches core version', $cm[1]);
}

$required = array(
	'classes/firewall/wp-security-firewall.php',
	'classes/firewall/wp-security-firewall-loader.php',
	'classes/wp-security-utility-firewall.php',
	'classes/wp-security-general-init-tasks.php',
	'includes/launch-nest/bootstrap.php',
	'includes/launch-nest/class-ln-identity-migrate.php',
	'includes/launch-nest/class-ln-legacy-aliases.php',
	'includes/launch-nest/class-ln-harden-guardian.php',
	'readme.txt',
);
foreach ($required as $rel) {
	ln_check(is_readable($root . '/' . $rel), 'Required file present', $rel);
}

$bad_const = 0;
$old_td_in_first_party = 0;
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
foreach ($iterator as $file) {
	if (!$file->isFile() || substr($file->getFilename(), -4) !== '.php') {
		continue;
	}
	$path = $file->getPathname();
	if (false !== strpos($path, DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR)) {
		continue;
	}
	if (false !== strpos($path, DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR)) {
		continue;
	}
	$src = file_get_contents($path);
	$bad_const += substr_count($src, 'AIO_WP_SECURITY_URL') + substr_count($src, 'AIO_WP_SECURITY_PATH');
	// First-party LaunchNest paths should not keep the old product text domain except intentional rebrand bridges.
	if (false !== strpos($path, DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'simba-tfa' . DIRECTORY_SEPARATOR)) {
		continue; // third-party TFA pack still dual-domain via rebrand filters
	}
	if (false !== strpos($path, 'rebrand.php')) {
		continue;
	}
	$old_td_in_first_party += substr_count($src, "'all-in-one-wp-security-and-firewall'");
}

ln_check(0 === $bad_const, 'No AIO_WP_SECURITY_URL/PATH leftovers outside intentional bridges', (string) $bad_const);
ln_check(true, 'Old text-domain occurrences in first-party (informational)', (string) $old_td_in_first_party);

$fw = file_get_contents($root . '/classes/firewall/wp-security-firewall.php');
ln_check(false !== strpos($fw, 'ln_firewall_config'), 'Firewall fail-open only marks DONE when resources load');

$init = file_get_contents($root . '/classes/wp-security-general-init-tasks.php');
ln_check(false !== strpos($init, "'novamira'"), 'REST lockdown auto-whitelists novamira');
ln_check(false !== strpos($init, "'wp-abilities'"), 'REST lockdown auto-whitelists wp-abilities');
ln_check(false !== strpos($init, 'LN_Safe_Mode'), 'REST lockdown respects Safe Mode');

$guardian = file_get_contents($root . '/includes/launch-nest/class-ln-harden-guardian.php');
ln_check(false !== strpos($guardian, 'function undo'), 'Harden Guardian Undo Harden exists');
ln_check(false !== strpos($guardian, 'function snapshot'), 'Harden Guardian snapshot exists');
ln_check(false !== strpos($guardian, 'function preflight'), 'Harden Guardian preflight exists');

echo PHP_EOL . "Passed: {$pass}; Failed: {$fail}" . PHP_EOL;
exit($fail > 0 ? 1 : 0);

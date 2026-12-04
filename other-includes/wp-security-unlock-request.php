<?php if (!defined('ABSPATH')) die('No direct access.'); ?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="en" lang="en">
<head profile="http://gmpg.org/xfn/11">
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<title><?php bloginfo('name'); ?></title>
<?php
global $ln_security;
$display_form = true;
//Make this page look like the WP login page
wp_admin_css('login', true);
wp_admin_css('colors-fresh', true);
do_action('login_head'); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core hook.
$login_header_url   = 'http://wordpress.org/';
$login_header_title = __('Powered by WordPress', 'launchnest-security');
?>
</head>

<body class="login login-action-login wp-core-ui ln-unlock-request">
<div id="login">
<h1><a href="<?php echo esc_url($login_header_url); ?>" title="<?php echo esc_attr($login_header_title); ?>"><?php bloginfo('name'); ?></a></h1>
	
<?php
if (isset($_POST['ln_unlock_request'])) {
	if (!(isset($_POST['_wpnonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'])), 'ln-unlock-nonce'))) {
		$ln_security->debug_logger->log_debug("Nonce check failed for unlock.", 4);
		die("Nonce check failed for unlock.");
	}
	
	//This catches the $_POST from the "Request Unlock" button on the main WP login page
	$unlock_encoded_info = isset($_POST['ln-unlock-string-info']) ? sanitize_text_field(wp_unslash($_POST['ln-unlock-string-info'])) : '';
	$unlock_secret_string = $ln_security->configs->get_value('ln_unlock_request_secret_key');
	$unlock_temp_string = isset($_POST['ln-unlock-temp-string']) ? sanitize_text_field(wp_unslash($_POST['ln-unlock-temp-string'])) : '';
	$submitted_encoded_string = base64_encode($unlock_temp_string.$unlock_secret_string);
	if ($submitted_encoded_string !== $unlock_encoded_info) {
		//Someone somehow landed on this page directly without clicking the unlock button on login form
		echo '<div id="login_error">'.esc_html__('ERROR: Unable to process your request!', 'launchnest-security').'</div>';
		die();
	} elseif ($display_form) {
		ln_display_unlock_form();
	}
} //End if block

if (isset($_POST['ln_wp_submit_unlock_request'])) {
	if (!(isset($_POST['_wpnonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'])), 'ln-unlock-request-nonce'))) {
		$ln_security->debug_logger->log_debug("Nonce check failed for unlock request.", 4);
		die("Nonce check failed for unlock request.");
	}
	
	//This catches the $_POST when someone submits the form from our special unlock request page where visitor enters email address
	$errors = '';

	$email = isset($_POST['ln_unlock_request_email']) ? sanitize_email(wp_unslash($_POST['ln_unlock_request_email'])) : '';
	if (empty($email) || !is_email($email)) {
		$errors .= __('Enter a valid email address', 'launchnest-security');
	}
	
	if ($errors) {
		$display_form = true;
		echo '<div id="login_error"><p>'.esc_html($errors).'</p></div>';
		$sanitized_email = sanitize_email($email);
		ln_display_unlock_form($sanitized_email);
	} else {
		$locked_user = get_user_by('email', $email);
		if (!$locked_user) {
			//user with this email does not exist in the system
			$errors = __('User account not found.', 'launchnest-security');
			echo '<div id="login_error"><p>'.esc_html($errors).'</p></div>';
		} else {
			//Process unlock request
			//Generate a special code and unlock url
			$ln_locked_user_id = $locked_user->ID;
			$ip = LN_Security_Utility_IP::get_user_ip_address(); //Get the IP address of user
			if (empty($ip)) {
				$ln_unlock_url = false;
			} else {
				$ln_unlock_url = LN_Security_User_Login::generate_unlock_request_link($ip, $ln_locked_user_id);
			}

			if (!$ln_unlock_url) {
				//No entry found in lockout table with this IP range
				$ln_unlock_error_msg = __('Error: No locked entry was found in the database matching your IP address range and user account.', 'launchnest-security');
				echo '<div id="login_error"><p>'.esc_html($ln_unlock_error_msg).'</p></div>';
			} else {
				//Send an email to the user
				LN_Security_User_Login::send_unlock_request_email($email, $ln_unlock_url);
				echo '<p class="message">' . esc_html__('An email has been sent to you with the unlock instructions.', 'launchnest-security') . '</p>';
			}
		}
		$display_form = false;
	}
}
?>
</div> <!-- end #login -->

</body>
</html>
<?php
function ln_display_unlock_form($email = '') {
?>
<div class="message">
	<p><?php esc_html_e('You are here because you have been locked out due to too many incorrect login attempts.', 'launchnest-security');?></p>
	<p><?php esc_html_e('Enter your email address and you will receive an email with instructions on how to unlock yourself.', 'launchnest-security');?></p>
</div>
<form name="loginform" id="loginform" action="<?php echo esc_url(wp_login_url()); ?>" method="post">
	<?php wp_nonce_field('ln-unlock-request-nonce'); ?>
	<?php
	if (isset($_POST['ln-woo-login'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- not processing anything
		echo '<input type="hidden" name="ln-woo-login" id="ln-woo-login" value="1" />';
	}
	?>
	<p>
		<label for="ln_unlock_request_email"><?php esc_html_e('Email Address', 'launchnest-security'); ?><br>
		<input type="text" name="ln_unlock_request_email" id="ln_unlock_request_email" class="input" value="<?php echo esc_attr($email); ?>" size="20"></label>
	</p>
	<p class="submit">
		<input type="submit" name="ln_wp_submit_unlock_request" id="ln_wp_submit_unlock_request" class="button button-primary button-large" value="<?php esc_attr_e('Send unlock request', 'launchnest-security'); ?>">
	</p>
</form>
<?php
}
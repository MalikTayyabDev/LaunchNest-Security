<?php
if (!defined('ABSPATH')) {
	exit;//Exit if accessed directly
}

class LN_Security_WP_Footer_Content {

	public function __construct() {
		//Add content that need to be outputted in the footer area.

		global $ln_security;
		
		// For WooCommerce forms.
		// Only proceed if WooCommerce installed and active
		if (LN_Security_Utility::is_woocommerce_plugin_active()) {
			if ('1' == $ln_security->configs->get_value('ln_enable_woo_login_captcha') || '1' == $ln_security->configs->get_value('ln_enable_woo_register_captcha') || '1' == $ln_security->configs->get_value('ln_enable_woo_checkout_captcha') || '1' == $ln_security->configs->get_value('ln_enable_woo_lostpassword_captcha')) {
				$ln_security->captcha_obj->print_captcha_api_woo();
			}
		}

		// Activate the copy protection feature for non-admin users
		$copy_protection_active = $ln_security->configs->get_value('ln_copy_protection') == '1';
		if ($copy_protection_active && !LN_Security_Utility_Permissions::has_manage_cap()) {
			$this->output_copy_protection_code();
		}
		
		//TODO - add other footer output content here
	}

	public function output_copy_protection_code() {
		?>
		<style>
			:root {
				-webkit-user-select: none;
				-webkit-touch-callout: none;
				-ms-user-select: none;
				-moz-user-select: none;
				user-select: none;
			}
		</style>
		<script type="text/javascript">
			/*<![CDATA[*/
			document.oncontextmenu = function(event) {
				if (event.target.tagName != 'INPUT' && event.target.tagName != 'TEXTAREA') {
					event.preventDefault();
				}
			};
			document.ondragstart = function() {
				if (event.target.tagName != 'INPUT' && event.target.tagName != 'TEXTAREA') {
					event.preventDefault();
				}
			};
			/*]]>*/
		</script>
		<?php
	}
}//End of class

<?php
/**
 * Parent class for all admin menu classes
 */

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

abstract class LN_Security_Admin_Menu {
	
	/**
	 * Specify the menu slug
	 *
	 * @var string
	 */
	protected $menu_page_slug;

	/**
	 * Specify all the tabs of this menu
	 *
	 * @var array
	 */
	protected $menu_tabs;

	/**
	 * Constructor adds a admin menu
	 *
	 * @param string $title - Title of menu to be rendered
	 */
	public function __construct($title) {
		$this->setup_menu_tabs();
		$this->render_page($title);
	}

	/**
	 * Render the menu page
	 *
	 * @param string $title - the page title
	 *
	 * @return void
	 */
	protected function render_page($title) {
		$current_tab = $this->get_current_tab();
		$brand_name = function_exists('ln_security_brand_name') ? ln_security_brand_name() : 'LaunchNest Security';
		$logo_url = LN_SECURITY_URL . '/images/plugin-logos/ln-logo-on-dark.svg';
		$advanced_url = admin_url('admin.php?page=' . (defined('LNSEC_ADVANCED_MENU_SLUG') ? LNSEC_ADVANCED_MENU_SLUG : 'lnsec_command'));
		?>
		<div class="wrap" id="ln-security-wrap">
			<?php /* Standalone h1 so WP admin notices insert here — not inside the navy shell. */ ?>
			<h1 class="ln-document-title"><?php echo esc_html($title); ?></h1>
			<header class="ln-shell-header" aria-label="<?php echo esc_attr($brand_name); ?>">
				<div class="ln-shell-header__brand">
					<span class="ln-shell-header__mark">
						<img src="<?php echo esc_url($logo_url); ?>" alt="" width="40" height="40" />
					</span>
					<div>
						<p class="ln-shell-header__product"><?php echo esc_html($brand_name); ?></p>
						<p class="ln-shell-header__page"><?php echo esc_html($title); ?></p>
					</div>
				</div>
				<div class="ln-shell-header__actions">
					<?php if ($this->menu_page_slug !== (defined('LNSEC_ADVANCED_MENU_SLUG') ? LNSEC_ADVANCED_MENU_SLUG : 'lnsec_command')) : ?>
						<a class="ln-shell-header__link" href="<?php echo esc_url($advanced_url); ?>"><?php esc_html_e('Command Center', 'launchnest-security'); ?></a>
					<?php else : ?>
						<a class="ln-shell-header__link" href="<?php echo esc_url(admin_url('admin.php?page=' . LNSEC_MAIN_MENU_SLUG)); ?>"><?php esc_html_e('Open Dashboard', 'launchnest-security'); ?></a>
					<?php endif; ?>
					<span class="ln-shell-header__chip"><?php esc_html_e('Protect · Prove · Recover', 'launchnest-security'); ?></span>
				</div>
			</header>
			<?php $this->render_tabs($current_tab); ?>
			<div id="poststuff" class="ln-shell-body">
				<div id="post-body">
					<?php call_user_func($this->menu_tabs[$current_tab]['render_callback']); ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render the menu tabs for this page
	 *
	 * @param string $current_tab - the current tab
	 *
	 * @return void
	 */
	protected function render_tabs($current_tab) {
		echo '<h2 class="nav-tab-wrapper">';
		foreach ($this->menu_tabs as $tab_key => $tab_info) {
			$active = $current_tab == $tab_key ? 'nav-tab-active' : '';
			echo '<a class="nav-tab ' . esc_attr($active) . '" href="?page=' . esc_attr($this->menu_page_slug) . '&tab=' . esc_attr($tab_key) . '">' . esc_html($tab_info['title']) . '</a>';
		}
		echo '</h2>';
	}

	/**
	 * Get valid current tab slug.
	 *
	 * @return string - current valid tab slug or empty string
	 */
	protected function get_current_tab() {
		if (is_array($this->menu_tabs) && !empty($this->menu_tabs)) {
			$tab_keys = array_keys($this->menu_tabs);
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- PCP warning. No nonce available.
			if (empty($_GET['tab'])) {
				return $tab_keys[0];
			} else {
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- PCP warning. No nonce available.
				$current_tab = sanitize_text_field(wp_unslash($_GET['tab']));
				return in_array($current_tab, $tab_keys) ? $current_tab : $tab_keys[0];
			}
		} else {
			return '';
		}
	}

	/**
	 * This function checks to see if there is a display condition for the tab and if so runs it otherwise it returns true to display the tab
	 *
	 * @param array $tab_info - the tab information array contains keys like title, render_callback and display_condition_callback
	 *
	 * @return boolean - true if the tab should be displayed or false to hide it
	 */
	protected function should_display_tab($tab_info) {
		return LN_Security_Utility::apply_callback_filter($tab_info, 'display_condition_callback');
	}

	/**
	 * Shows postbox for settings menu
	 *
	 * @param string $id      - css ID for postbox
	 * @param string $title   - title of the postbox section
	 * @param string $content - the content of the postbox
	 **/
	protected function postbox_toggle($id, $title, $content) {
		//Always send string with translation markers in it
		?>
		<div id="<?php echo esc_attr($id); ?>" class="postbox">
			<div class="handlediv" title="<?php echo esc_html__('Press to toggle', 'launchnest-security'); ?>"><br /></div>
			<h3 class="hndle"><span><?php echo esc_html($title); ?></span></h3>
			<div class="inside">
			<?php echo wp_kses_post($content); ?>
			</div>
		</div>
		<?php
	}
	
	/**
	 * Display a postbox with a title and content.
	 *
	 * This function generates and outputs HTML markup for a postbox with a specified title
	 * and content. The title and content should be provided as parameters, and they will be
	 * automatically escaped for security. The function ensures that translation markers are
	 * included in the output strings.
	 *
	 * @param string $title   - The title of the postbox.
	 * @param string $content - The content to be displayed inside the postbox.
	 *
	 * @return void
	 */
	public function postbox($title, $content) {
		// Always send string with translation markers in it
		?>
		<div class="postbox">
			<h3 class="hndle"><?php echo esc_html($title); ?></h3>
			<div class="inside">
				<?php echo wp_kses_post($content); ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render settings successfully updated message
	 *
	 * @param bool $return_instead_of_echo - This is used for when the function needs to return the message
	 *
	 * @return string|void
	 */
	public function show_msg_settings_updated($return_instead_of_echo = false) {
		ob_start();
		echo '<div id="ln_message" class="updated fade"><p><strong>';
		esc_html_e('The settings have been successfully updated.', 'launchnest-security');
		echo '</strong></p></div>';
		if ($return_instead_of_echo) return ob_get_clean();
		ob_end_flush();
	}

	/**
	 * Render settings successfully updated message
	 *
	 * @param bool $return_instead_of_echo - This is used for when the function needs to return the message
	 *
	 * @return string|void
	 */
	public static function show_msg_settings_updated_st($return_instead_of_echo = false) {
		ob_start();
		echo '<div id="ln_message" class="updated fade"><p><strong>';
		esc_html_e('The settings have been successfully updated.', 'launchnest-security');
		echo '</strong></p></div>';
		if ($return_instead_of_echo) return ob_get_clean();
		ob_end_flush();
	}

	/**
	 * Renders record(s) successfully deleted message at top of page.
	 *
	 * @param bool $return_instead_of_echo - This is used for when the function needs to return the message.
	 * @param bool $only_text              - Whether to only echo/return the text without div.
	 *
	 * @return string|void
	 */
	public static function show_msg_record_deleted_st($return_instead_of_echo = false, $only_text = false) {
		ob_start();
		esc_html_e('The selected record(s) has been deleted successfully.', 'launchnest-security');

		if (!$only_text) return LN_Security_Admin_Menu::show_msg_updated_st(ob_get_clean(), $return_instead_of_echo);

		if ($return_instead_of_echo) return ob_get_clean();

		ob_end_flush();
	}

	/**
	 * Renders record(s) unsuccessfully deleted message at top of page.
	 *
	 * @param bool $return_instead_of_echo - This is used for when the function needs to return the message.
	 * @param bool $only_text              - Whether to only echo/return the text without div.
	 *
	 * @return string|void
	 */
	public static function show_msg_record_not_deleted_st($return_instead_of_echo = false, $only_text = false) {
		ob_start();
		esc_html_e('The selected record(s) have failed to delete.', 'launchnest-security');

		if (!$only_text) return LN_Security_Admin_Menu::show_msg_error_st(ob_get_clean(), $return_instead_of_echo);

		if ($return_instead_of_echo) return ob_get_clean();

		ob_end_flush();
	}

	/**
	 * Render successfully updated message
	 *
	 * @param string $msg                    - This contains the message to show
	 * @param bool   $return_instead_of_echo - This is used for when the function needs to return the message
	 *
	 * @return string|void
	 */
	public function show_msg_updated($msg, $return_instead_of_echo = false) {
		ob_start();
		echo '<div id="ln_message" class="updated fade"><p><strong>';
		echo nl2br(esc_html($msg));
		echo '</strong></p></div>';
		if ($return_instead_of_echo) return ob_get_clean();
		ob_end_flush();
	}

	/**
	 * Render successfully updated message
	 *
	 * @param string $msg                    - This contains the message to show
	 * @param bool   $return_instead_of_echo - This is used for when the function needs to return the message
	 *
	 * @return string|void
	 */
	public static function show_msg_updated_st($msg, $return_instead_of_echo = false) {
		ob_start();
		echo '<div id="ln_message" class="updated fade"><p><strong>';
		echo nl2br(esc_html($msg));
		echo '</strong></p></div>';
		if ($return_instead_of_echo) return ob_get_clean();
		ob_end_flush();
	}

	/**
	 * Render error message
	 *
	 * @param string $error_msg              - This contains the message to show
	 * @param bool   $return_instead_of_echo - This is used for when the function needs to return the message
	 *
	 * @return string|void
	 */
	public function show_msg_error($error_msg, $return_instead_of_echo = false) {
		ob_start();
		echo '<div id="ln_message" class="error"><p><strong>';
		echo nl2br(esc_html($error_msg));
		echo '</strong></p></div>';
		if ($return_instead_of_echo) return ob_get_clean();
		ob_end_flush();
	}

	/**
	 * Render error message
	 *
	 * @param string $error_msg              - This contains the message to show
	 * @param bool   $return_instead_of_echo - This is used for when the function needs to return the message
	 *
	 * @return string|void
	 */
	public static function show_msg_error_st($error_msg, $return_instead_of_echo = false) {
		ob_start();
		echo '<div id="ln_message" class="error"><p><strong>';
		echo nl2br(esc_html($error_msg));
		echo '</strong></p></div>';
		if ($return_instead_of_echo) return ob_get_clean();
		ob_end_flush();
	}
}

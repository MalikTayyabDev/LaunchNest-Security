<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

class LN_Security_Spam_Menu extends LN_Security_Admin_Menu {
	
	/**
	 * Spam menu slug
	 *
	 * @var string
	 */
	protected $menu_page_slug = LNSEC_SPAM_MENU_SLUG;
	
	/**
	 * Constructor adds menu for Spam prevention
	 */
	public function __construct() {
		parent::__construct(__('Spam prevention', 'launchnest-security'));
	}
	
	/**
	 * This function will setup the menus tabs by setting the array $menu_tabs
	 *
	 * @return void
	 */
	protected function setup_menu_tabs() {
		$menu_tabs = array(
			'comment-spam' => array(
				'title' => __('Comment spam', 'launchnest-security'),
				'render_callback' => array($this, 'render_comment_spam'),
			),
			'comment-spam-ip-monitoring' => array(
				'title' => __('Comment spam IP monitoring', 'launchnest-security'),
				'render_callback' => array($this, 'render_comment_spam_ip_monitoring'),
			),
		);

		$this->menu_tabs = array_filter($menu_tabs, array($this, 'should_display_tab'));
	}
	
	/**
	 * Renders the submenu's comment spam ip monitoring tab body.
	 *
	 * @return Void
	 */
	protected function render_comment_spam() {
		global $ln_security;

		$ln_commands = new LN_Security_Commands();
		$comment_spam_data = $ln_commands->get_comment_spam_data();

		$ln_security->include_template('wp-admin/spam-prevention/comment-spam.php', false, $comment_spam_data);
	}

	/**
	 * Renders the submenu's comment spam ip monitoring tab body.
	 *
	 * @return Void
	 */
	protected function render_comment_spam_ip_monitoring() {
		global $ln_security, $wpdb;

		$ln_commands = new LN_Security_Commands();
		$comment_spam_data = $ln_commands->get_comment_spam_data();

		include_once 'wp-security-list-comment-spammer-ip.php'; // For rendering the LN_Security_List_Table in tab2
		$spammer_ip_list = new LN_Security_List_Comment_Spammer_IP();

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- PCP warning. No nonce.
		$page = isset($_REQUEST['page']) ? sanitize_text_field(wp_unslash($_REQUEST['page'])) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- PCP warning. No nonce.
		$tab = isset($_REQUEST['tab']) ? sanitize_text_field(wp_unslash($_REQUEST['tab'])) : '';
		
		$min_block_comments = $ln_security->configs->get_value('ln_spam_ip_min_comments_block');
		$total_results_count = 0;
		$todays_blocked_count = 0;
		if (!empty($min_block_comments)) {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery -- We can't use $wpdb->prepare with %i because our plugin supports WordPress < 6.2.
			$total_results = $wpdb->get_results($wpdb->prepare('SELECT * FROM '.LNSEC_TBL_PERM_BLOCK.' WHERE block_reason=%s', 'spam'));
			$total_results_count = count($total_results);
			if (!empty($total_results)) {
				foreach ($total_results as $blocked_item) {
					$now_date_time = new DateTime('now', new DateTimeZone('UTC'));
					$blocked_date = new DateTime('@'.$blocked_item->created); //@ with timestamp creates correct DateTime
					if ($blocked_date->format('Y-m-d') == $now_date_time->format('Y-m-d')) {
						//there was an IP added to permanent block list today
						++$todays_blocked_count;
					}
				}
			}
		}

		$ln_security->include_template('wp-admin/spam-prevention/comment-spam-ip-monitoring.php',
			false,
			array(
				'comment_spam_data' => $comment_spam_data,
				'spammer_ip_list' => $spammer_ip_list,
				'page' => $page,
				'tab' => $tab,
				'min_block_comments' => $ln_security->configs->get_value('ln_spam_ip_min_comments_block'),
				'total_results_count' => $total_results_count,
				'todays_blocked_count' => $todays_blocked_count,
			)
		);
	}
}

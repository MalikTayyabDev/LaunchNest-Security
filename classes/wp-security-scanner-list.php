<?php

if (!defined('ABSPATH')) die('No direct access allowed');

if (trait_exists('LN_Security_Scanner_List_Trait')) return;

trait LN_Security_Scanner_List_Trait {

	/**
	 * Renders the severity column.
	 *
	 * @param array $item - Data for the columns on the current row.
	 *
	 * @return void
	 */
	public function column_severity($item) {
		switch ($item['severity']) {
			case 'critical':
				echo '<span class="ln-scanner-results-severity ln-scanner-critical-severity">'.esc_html__('Critical', 'launchnest-security').'</span>';
				break;
			case 'high':
				echo '<span class="ln-scanner-results-severity ln-scanner-high-severity">'.esc_html__('High', 'launchnest-security').'</span>';
				break;
			case 'medium':
				echo '<span class="ln-scanner-results-severity ln-scanner-medium-severity">'.esc_html__('Medium', 'launchnest-security').'</span>';
				break;
			case 'obfuscation':
				echo '<span class="ln-scanner-results-severity ln-scanner-medium-severity">'.esc_html__('Obfuscation', 'launchnest-security').'</span>';
				break;
			case 'low':
				echo '<span class="ln-scanner-results-severity ln-scanner-low-severity">'.esc_html__('Low', 'launchnest-security').'</span>';
				break;
		}
	}

	/**
	 * Renders the type column.
	 *
	 * @param array $item - Data for the columns on the current row.
	 *
	 * @return void
	 */
	public function column_type($item) {
		switch ($item['type']) {
			case 'file':
				esc_html_e('File change', 'launchnest-security');
				break;
			case 'database':
				esc_html_e('Database vulnerability', 'launchnest-security');
				break;
			case 'malware':
				esc_html_e('Malware', 'launchnest-security');
				break;
			case 'blacklist':
				esc_html_e('Blacklisted', 'launchnest-security');
				break;
		}
	}
}

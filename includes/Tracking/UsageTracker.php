<?php
/**
 * The shared Zorem tracking library, limited to what its popup describes.
 *
 * @package AiAgentOs
 */

declare( strict_types=1 );

namespace AiAgentOs\Tracking;

defined( 'ABSPATH' ) || exit;

/**
 * Two differences from the library (zorem-tracking/, never edited):
 *
 *   1. It runs without WooCommerce. The library calls WooCommerce functions
 *      and would stop with an error on a plain WordPress site.
 *   2. It never sends order counts, sales or shipping totals. The popup says no
 *      order information is collected, and this plugin has no use for it.
 *
 * Load the library before this class: another Zorem plugin may have done so.
 */
final class UsageTracker extends \WC_Trackers {

	/**
	 * What one weekly report contains.
	 *
	 * Without permission to share site details it is only the site's address,
	 * the administrator's email and the email choice.
	 *
	 * @return array<string, mixed>
	 */
	public function get_tracking_data(): array {
		$prefix = $this->plugin_slug_with_hyphens;
		$data   = array(
			'plugin'                => $this->plugin_name,
			'plugin_slug'           => $this->plugin_slug,
			'setting_page_type'     => $this->setting_page_type,
			'setting_page_location' => $this->setting_page_location,
			'parent_menu_type'      => $this->parent_menu_type,
			'menu_slug'             => $this->menu_slug,
			'user_id'               => $this->user_id,
			'url'                   => home_url(),
			'email'                 => get_option( 'admin_email' ),
			'opt_in'                => get_option( $prefix . '_optin_email_notification', 0 ),
		);

		if ( 1 === (int) get_option( $prefix . '_enable_usage_data', 0 ) ) {
			$plugins = $this->get_all_plugins();

			$data['theme']          = $this->get_theme_info();
			$data['wp']             = $this->get_wordpress_info();
			$data['server']         = $this->get_server_info();
			$data['active_plugins'] = $plugins['active_plugins'];

			if ( function_exists( 'WC' ) && function_exists( 'get_woocommerce_currency' ) && WC()->countries ) {
				$data['currency'] = get_woocommerce_currency();
				$data['country']  = WC()->countries->get_base_country();
			}
		}

		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- The shared library's own filter.
		return (array) apply_filters( 'zorem_tracking_data', $data );
	}

	/**
	 * The active theme.
	 *
	 * @return array<string, string>
	 */
	public function get_theme_info(): array {
		$theme = wp_get_theme();

		return array(
			'name'        => (string) $theme->get( 'Name' ),
			'version'     => (string) $theme->get( 'Version' ),
			'child_theme' => is_child_theme() ? 'yes' : 'no',
			'wc_support'  => current_theme_supports( 'woocommerce' ) ? 'yes' : 'no',
			'block_theme' => wp_is_block_theme() ? 'yes' : 'no',
		);
	}

	/**
	 * WordPress itself.
	 *
	 * @return array<string, mixed>
	 */
	public function get_wordpress_info(): array {
		$memory = max( wp_convert_hr_to_bytes( (string) WP_MEMORY_LIMIT ), wp_convert_hr_to_bytes( (string) ini_get( 'memory_limit' ) ) );

		if ( ! function_exists( 'get_dropins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		return array(
			'memory_limit' => size_format( $memory ),
			'debug_mode'   => defined( 'WP_DEBUG' ) && WP_DEBUG ? 'Yes' : 'No',
			'locale'       => get_locale(),
			'version'      => get_bloginfo( 'version' ),
			'multisite'    => is_multisite() ? 'Yes' : 'No',
			'env_type'     => wp_get_environment_type(),
			'dropins'      => array_keys( get_dropins() ),
		);
	}

	/**
	 * The server. `php_time_limt` is spelled the way the tracking website expects it.
	 *
	 * @return array<string, mixed>
	 */
	public function get_server_info(): array {
		global $wpdb;

		return array(
			'software'             => isset( $_SERVER['SERVER_SOFTWARE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ) : '',
			'php_version'          => PHP_VERSION,
			'php_post_max_size'    => size_format( wp_convert_hr_to_bytes( (string) ini_get( 'post_max_size' ) ) ),
			'php_time_limt'        => ini_get( 'max_execution_time' ),
			'php_max_input_vars'   => ini_get( 'max_input_vars' ),
			'php_suhosin'          => extension_loaded( 'suhosin' ) ? 'Yes' : 'No',
			'mysql_version'        => $wpdb->db_version(),
			'php_max_upload_size'  => size_format( wp_max_upload_size() ),
			'php_default_timezone' => date_default_timezone_get(),
			'php_soap'             => class_exists( 'SoapClient' ) ? 'Yes' : 'No',
			'php_fsockopen'        => function_exists( 'fsockopen' ) ? 'Yes' : 'No',
			'php_curl'             => function_exists( 'curl_init' ) ? 'Yes' : 'No',
		);
	}
}

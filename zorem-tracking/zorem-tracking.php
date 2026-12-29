<?php
/**
 * Zorem usage tracking: one library, the same copy in every Zorem plugin.
 *
 * Change it only in the zorem-tracking repository, then copy the whole folder
 * into each plugin. Nothing here may depend on the plugin it ships in.
 *
 * @package Zorem_Tracking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( !class_exists( 'WC_Trackers' ) ) {
	class WC_Trackers {
		
		/**
		 * Library version, used as the asset cache-buster.
		 *
		 * This folder is shared by every Zorem plugin, so it must never call a
		 * host plugin's global (e.g. cev_pro()). Bump this when the CSS/JS changes.
		 *
		 * @var string
		 */
		const VERSION = '1.2.0';

		/**
		 * URL to the AST Tracker API endpoint.
		 *
		 * @var string
		 */
		private static $api_url = 'https://tracking.zorem.com/wp-json/usage-tracking/v1/update';
		public $plugin_name;
		public $plugin_slug;
		public $user_id;
		public $setting_page_type;
		public $setting_page_location;
		public $parent_menu_type;
		public $menu_slug;
		public $plugin_id;
		public $plugin_slug_with_hyphens;
		public $option_prefix;
		/**
		 * Initialize the main plugin function
		*/
		public function __construct( $plugin_name, $plugin_slug, $user_id, $setting_page_type, $setting_page_location, $parent_menu_type, $menu_slug, $plugin_id ) {				
			$this->plugin_name = $plugin_name;
			$this->plugin_slug = $plugin_slug;
			$this->user_id = $user_id;
			$this->setting_page_type = $setting_page_type;
			$this->setting_page_location = $setting_page_location;
			$this->parent_menu_type = $parent_menu_type;
			$this->menu_slug = $menu_slug;
			$this->plugin_id = $plugin_id;
			$this->plugin_slug_with_hyphens = str_replace('-', '_', $this->plugin_slug);
			add_action('admin_enqueue_scripts', array($this, 'enqueue_plugin_styles'));
			$this->init();			
		}
		
		/**
		 * One object per plugin, by plugin slug.
		 *
		 * @var WC_Trackers[]
		 */
		private static $instances = array();

		/**
		 * Get the object of one plugin.
		 *
		 * @return WC_Trackers
		 */
		public static function get_instance( $plugin_name, $plugin_slug, $user_id, $setting_page_type, $setting_page_location, $parent_menu_type, $menu_slug, $plugin_id ) {

			if ( ! isset( self::$instances[ $plugin_slug ] ) ) {
				self::$instances[ $plugin_slug ] = new self( $plugin_name, $plugin_slug, $user_id, $setting_page_type, $setting_page_location, $parent_menu_type, $menu_slug, $plugin_id );
			}

			return self::$instances[ $plugin_slug ];
		}
		/*
		* init from parent mail class
		*/
		public function init() {
			
			add_action( 'wp_ajax_' . $this->plugin_slug_with_hyphens . '_activate_usage_data', array( $this, 'ast_activate_usage_data_fun') );
			add_action( 'wp_ajax_' . $this->plugin_slug_with_hyphens . '_skip_usage_data', array( $this, 'ast_skip_usage_data_fun') );	
			add_action( 'zorem_usage_data_' . $this->plugin_slug_with_hyphens, array( $this, 'send_tracking_data' ) );	

			// In the footer, not as a notice: some plugins remove every notice from their screens.
			// A plugin with a class of its own shows its own box.
			if ( self::class === static::class ) {
				add_action( 'admin_footer', array( $this, 'load_admin_page' ) );
			}
			
			add_action( 'admin_init', array( $this, 'set_unset_usage_data_cron') );

			// Wherever the choice is changed: the box, a plugin's own settings or the Zorem Data Sharing screen.
			add_action( 'update_option_' . $this->plugin_slug_with_hyphens . '_optin_email_notification', array( $this, 'email_choice_changed' ), 10, 2 );
		
		}
		/**
		 * Whether this user may answer for the store.
		 *
		 * @return bool
		 */
		private function can_answer() {
			return current_user_can( 'manage_options' ) || current_user_can( 'manage_woocommerce' );
		}

		/**
		 * Whether the box shows: this plugin's screen, not answered yet.
		 *
		 * @return bool
		 */
		private function is_box_due() {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended -- Read-only admin-page check; no state change.
			$zt_page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';

			return $zt_page === $this->menu_slug && ! get_option( $this->plugin_slug_with_hyphens . '_usage_data_selector' ) && $this->can_answer();
		}

		/**
		 * Load the box's files, only where it shows.
		 */
		public function enqueue_plugin_styles() {
			if ( ! $this->is_box_due() ) {
				return;
			}
			wp_enqueue_style( 'plugin-css', plugin_dir_url( __FILE__ ) . 'assets/css/style.css', array(), self::VERSION );
			wp_enqueue_script( 'plugin-js', plugin_dir_url( __FILE__ ) . 'assets/js/main.js', array( 'jquery' ), self::VERSION, true );
		}

		/**
		 * Show the box.
		 */
		public function load_admin_page() {
			if ( $this->is_box_due() ) {
				$this->usage_data_signup_box();
			}
		}

		public function usage_data_signup_box() {
			
			include 'views/usage_data_signup_box.php';
		}
	
		/**
		 * AJAX: Allow & Continue.
		 */
		public function ast_activate_usage_data_fun() {
			check_ajax_referer( $this->plugin_slug_with_hyphens . '_usage_data_form', $this->plugin_slug_with_hyphens . '_usage_data_form_nonce' );
			$this->refuse_others();

			$usage = $this->plugin_slug_with_hyphens . '_enable_usage_data';
			$email = $this->plugin_slug_with_hyphens . '_optin_email_notification';

			$this->save_choices(
				isset( $_POST[ $usage ] ) ? (int) sanitize_text_field( wp_unslash( $_POST[ $usage ] ) ) : 0,
				isset( $_POST[ $email ] ) ? (int) sanitize_text_field( wp_unslash( $_POST[ $email ] ) ) : 0
			);
			wp_die();
		}

		/**
		 * AJAX: Skip.
		 */
		public function ast_skip_usage_data_fun() {
			check_ajax_referer( $this->plugin_slug_with_hyphens . '_usage_skip_form', $this->plugin_slug_with_hyphens . '_usage_skip_form_nonce' );
			$this->refuse_others();

			$this->save_choices( 0, 0 );
			wp_die();
		}

		/**
		 * Stop anyone who may not answer for the store.
		 */
		private function refuse_others() {
			if ( ! $this->can_answer() ) {
				wp_die( -1, 403 );
			}
		}

		/**
		 * Save both choices.
		 *
		 * @param int $usage 1 to share usage data, 0 not to.
		 * @param int $email 1 to get emails, 0 not to.
		 */
		public function save_choices( $usage, $email ) {
			$prefix = $this->plugin_slug_with_hyphens;
			$usage  = 1 === (int) $usage ? 1 : 0;
			$email  = 1 === (int) $email ? 1 : 0;

			update_option( $prefix . '_enable_usage_data', $usage );
			update_option( $prefix . '_optin_email_notification', $email );
			update_option( $prefix . '_usage_data_selector', true );

			$this->set_unset_usage_data_cron();

			// One-time opt-in confirmation email.
			if ( 1 === $email && ! get_option( $prefix . '_optin_confirmation_sent', false ) ) {
				$this->send_optin_confirmation_email();
				update_option( $prefix . '_optin_confirmation_sent', true );
			}
		}

		/**
		 * Emails were switched off: tell Zorem once, now. With both choices off no
		 * weekly report follows, so the emails would otherwise go on.
		 *
		 * @param mixed $old_value Choice before.
		 * @param mixed $value     Choice now.
		 */
		public function email_choice_changed( $old_value, $value ) {
			if ( 1 === (int) $old_value && 1 !== (int) $value ) {
				// At the end of the request, once the other choice is saved too.
				add_action( 'shutdown', array( $this, 'post_report' ) );
				// Ask for the confirmation email again if they opt in later: it is also what turns emails back on.
				delete_option( $this->plugin_slug_with_hyphens . '_optin_confirmation_sent' );
			}
		}

		public function set_unset_usage_data_cron() {
			$ast_enable_usage_data = get_option( $this->plugin_slug_with_hyphens . '_enable_usage_data', 0 );
			$ast_optin_email_notification = get_option( $this->plugin_slug_with_hyphens . '_optin_email_notification', 0 );
			if ( 0 == $ast_enable_usage_data && 0 == $ast_optin_email_notification ) {
				wp_clear_scheduled_hook( 'zorem_usage_data_' . $this->plugin_slug_with_hyphens );
			} else if ( ! wp_next_scheduled ( 'zorem_usage_data_' . $this->plugin_slug_with_hyphens ) ) {
				wp_schedule_event( time() + 10, 'weekly', 'zorem_usage_data_' . $this->plugin_slug_with_hyphens );
			}
		}
	
		public function send_tracking_data() {
			
			// Don't trigger this on AJAX Requests.
			if ( wp_doing_ajax() ) {
				return;
			}
			
			$ast_enable_usage_data = get_option( $this->plugin_slug_with_hyphens . '_enable_usage_data', 0 );
			$ast_optin_email_notification = get_option( $this->plugin_slug_with_hyphens . '_optin_email_notification', 0 );
		
			if ( 0 == $ast_enable_usage_data && 0 == $ast_optin_email_notification ) {
				return;
			}
			
			// Update time first before sending to ensure it is set.
			update_option( $this->plugin_slug_with_hyphens . '_usage_tracker_last_send', time() );
		
			$this->post_report();
		}

		/**
		 * Send one report. Holds only what the current choices allow.
		 */
		public function post_report() {
			wp_safe_remote_post(
				self::$api_url,
				array(
					'method'      => 'POST',
					'timeout'     => 45,
					'redirection' => 5,
					'httpversion' => '1.0',
					'blocking'    => false,
					'headers'     => array( 'user-agent' => 'zoremTracker/' . md5( esc_url_raw( home_url( '/' ) ) ) . ';' ),
					'body'        => wp_json_encode( $this->get_tracking_data() ),
					'cookies'     => array(),
				)
			);
		}

		/**
		 * Get all the tracking data.
		 *
		 * @return array
		 */
		public function get_tracking_data() {
			$data = array();
		
			$ast_enable_usage_data = get_option( $this->plugin_slug_with_hyphens . '_enable_usage_data', 0 );
			$ast_optin_email_notification = get_option( $this->plugin_slug_with_hyphens . '_optin_email_notification', 0 );
			
			// General site info.
			$data['plugin'] = $this->plugin_name;
			$data['plugin_slug'] = $this->plugin_slug;
			$data['setting_page_type'] = $this->setting_page_type;
			$data['setting_page_location'] = $this->setting_page_location;
			$data['parent_menu_type'] = $this->parent_menu_type;
			$data['menu_slug'] = $this->menu_slug;
			$data['user_id'] = $this->user_id;
			$data['url']   = home_url();
			$data['email'] = get_option( 'admin_email' );
			$data['opt_in'] = $ast_optin_email_notification;
			
			if ( 1 == $ast_enable_usage_data ) {
			
				$data['theme'] = $this->get_theme_info();
			
				// WordPress Info.
				$data['wp'] = $this->get_wordpress_info();
			
				// Server Info.
				$data['server'] = $this->get_server_info();
			
				// Plugin info.
				$all_plugins              = $this->get_all_plugins();
				$data['active_plugins']   = $all_plugins['active_plugins'];		
			
				// Shipping method info.
				$data['shipping_methods'] = $this->get_active_shipping_methods();	
				// get_order_counts

				$data['currency'] = get_woocommerce_currency();
				$data['country'] = WC()->countries->get_base_country();

				$data['order'] = $this->get_order_revenue();
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Vendored zorem-tracking library hook; the shared library owns this un-prefixed name.
				$data['settings'] = apply_filters( 'get_settings_data', $this->option_prefix);
				
			}
			$data = apply_filters( 'zorem_tracking_data', $data);
			return $data;
		}
	
		/**
		 * Get the current theme info, theme name and version.
		 *
		 * @return array
		 */
		public function get_theme_info() {
			$theme_data           = wp_get_theme();
			$theme_child_theme    = wc_bool_to_string( is_child_theme() );
			$theme_wc_support     = wc_bool_to_string( current_theme_supports( 'woocommerce' ) );
			$theme_is_block_theme = wc_bool_to_string( wc_current_theme_is_fse_theme() );
		
			return array(
				'name'        => $theme_data->get( 'Name' ),
				'version'     => $theme_data->get( 'Version' ),
				'child_theme' => $theme_child_theme,
				'wc_support'  => $theme_wc_support,
				'block_theme' => $theme_is_block_theme,
			);
		}
	
		/**
		 * Get WordPress related data.
		 *
		 * @return array
		 */
		public function get_wordpress_info() {
			$wp_data = array();
		
			$memory = wc_let_to_num( defined( 'WP_MEMORY_LIMIT' ) ? constant( 'WP_MEMORY_LIMIT' ) : '0' );
		
			if ( function_exists( 'memory_get_usage' ) ) {
				$system_memory = wc_let_to_num( @ini_get( 'memory_limit' ) );
				$memory        = max( $memory, $system_memory );
			}
		
			// WordPress 5.5+ environment type specification.
			// 'production' is the default in WP, thus using it as a default here, too.
			$environment_type = 'production';
			if ( function_exists( 'wp_get_environment_type' ) ) {
				$environment_type = wp_get_environment_type();
			}
		
			$wp_data['memory_limit'] = size_format( $memory );
			$wp_data['debug_mode']   = ( defined( 'WP_DEBUG' ) && WP_DEBUG ) ? 'Yes' : 'No';
			$wp_data['locale']       = get_locale();
			$wp_data['version']      = get_bloginfo( 'version' );
			$wp_data['multisite']    = is_multisite() ? 'Yes' : 'No';
			$wp_data['env_type']     = $environment_type;
			$wp_data['dropins']      = array_keys( get_dropins() );
		
			return $wp_data;
		}
	
		/**
		 * Get server related info.
		 *
		 * @return array
		 */
		public function get_server_info() {
			$server_data = array();
		
			if ( ! empty( $_SERVER['SERVER_SOFTWARE'] ) ) {
				$server_data['software'] = sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) );
			}
		
			if ( function_exists( 'phpversion' ) ) {
				$server_data['php_version'] = phpversion();
			}
		
			if ( function_exists( 'ini_get' ) ) {
				$server_data['php_post_max_size']  = size_format( wc_let_to_num( ini_get( 'post_max_size' ) ) );
				$server_data['php_time_limt']      = ini_get( 'max_execution_time' );
				$server_data['php_max_input_vars'] = ini_get( 'max_input_vars' );
				$server_data['php_suhosin']        = extension_loaded( 'suhosin' ) ? 'Yes' : 'No';
			}
		
			$database_version             = wc_get_server_database_version();
			$server_data['mysql_version'] = $database_version['number'];
		
			$server_data['php_max_upload_size']  = size_format( wp_max_upload_size() );
			$server_data['php_default_timezone'] = date_default_timezone_get();
			$server_data['php_soap']             = class_exists( 'SoapClient' ) ? 'Yes' : 'No';
			$server_data['php_fsockopen']        = function_exists( 'fsockopen' ) ? 'Yes' : 'No';
			$server_data['php_curl']             = function_exists( 'curl_init' ) ? 'Yes' : 'No';
		
			return $server_data;
		}
	
		/**
		 * Get all plugins grouped into activated or not.
		 *
		 * @return array
		 */
		public function get_all_plugins() {
			// Ensure get_plugins function is loaded.
			if ( ! function_exists( 'get_plugins' ) ) {
				include ABSPATH . '/wp-admin/includes/plugin.php';
			}
		
			$plugins             = get_plugins();
			$active_plugins_keys = get_option( 'active_plugins', array() );
			$active_plugins      = array();
		
			foreach ( $plugins as $k => $v ) {
				// Take care of formatting the data how we want it.
				$formatted         = array();
				$formatted['name'] = wp_strip_all_tags( $v['Name'] );
				if ( isset( $v['Version'] ) ) {
					$formatted['version'] = wp_strip_all_tags( $v['Version'] );
				}
				if ( isset( $v['Author'] ) ) {
					$formatted['author'] = wp_strip_all_tags( $v['Author'] );
				}
				if ( isset( $v['Network'] ) ) {
					$formatted['network'] = wp_strip_all_tags( $v['Network'] );
				}
				if ( isset( $v['PluginURI'] ) ) {
					$formatted['plugin_uri'] = wp_strip_all_tags( $v['PluginURI'] );
				}
				if ( in_array( $k, $active_plugins_keys ) ) {
					// Remove active plugins from list so we can show active and inactive separately.
					unset( $plugins[ $k ] );
					$active_plugins[ $k ] = $formatted;
				} else {
					$plugins[ $k ] = $formatted;
				}
			}
		
			return array(
				'active_plugins'   => $active_plugins,
				'inactive_plugins' => $plugins,
			);
		}	
	
		/**
		 * Get a list of all active shipping methods.
		 *
		 * @return array
		 */
		public function get_active_shipping_methods() {
			$active_methods   = array();
			$shipping_methods = WC()->shipping()->get_shipping_methods();
			global $wpdb;
			
			foreach ( $shipping_methods as $id => $shipping_method ) {
				if ( isset( $shipping_method->enabled ) && 'yes' === $shipping_method->enabled ) {
					
					// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
					$shipping_stats = $wpdb->get_row( $wpdb->prepare( "SELECT FLOOR( SUM(total_sales) ) as revenue, COUNT(*) as orders, SUM(shipping_total) as shipping_charge FROM {$wpdb->prefix}wc_order_stats as stats 	LEFT JOIN {$wpdb->prefix}woocommerce_order_items as order_items ON(stats.order_id = order_items.order_id) WHERE order_items.order_item_name = %s", $shipping_method->method_title ) );
					// phpcs:enable
					
					//echo '<pre>';print_r($results);echo '</pre>';exit;
					$active_methods[ $id ] = array(
						'title' => $shipping_method->method_title,
						'orders' => $shipping_stats->orders,
						'revenue' => $shipping_stats->revenue,
						'shipping_charge' => $shipping_stats->shipping_charge,
					);
				}
			}
		
			return $active_methods;
		}
		/**
		 * Get a list Order and revenue and Averag order value
		 *
		 * @return array
		 */
		public function get_order_revenue() {
			$data = [];
			$current_date = gmdate('Y-m-d H:i:s');
			$three_months_ago = gmdate('Y-m-d H:i:s', strtotime('-3 months'));
			$args = array(
				'before'    => $current_date,
				'after'     => $three_months_ago,
			);
			$report_three_month = new \Automattic\WooCommerce\Admin\API\Reports\Orders\Stats\Query( $args );
			$three_month_data = $report_three_month->get_data();
			$data['net_revenue_three'] = $three_month_data->totals->net_revenue;
			$data['avg_order_value_three'] = $three_month_data->totals->avg_order_value;
			$data['orders_count_three'] = $three_month_data->totals->orders_count;

			$twelve_months_ago = gmdate('Y-m-d H:i:s', strtotime('-12 months'));
			$args1 = array(
				'before'    => $current_date,
				'after'     => $twelve_months_ago,
			);
			$report_twelve_months = new \Automattic\WooCommerce\Admin\API\Reports\Orders\Stats\Query( $args1 );
			$twelve_month_data = $report_twelve_months->get_data();
			$data['net_revenue_twelve'] = $twelve_month_data->totals->net_revenue;
			$data['avg_order_value_twelve'] = $twelve_month_data->totals->avg_order_value;
			$data['orders_count_twelve'] = $twelve_month_data->totals->orders_count;

			return $data;
		}

		/**
		 * Send a one-time opt-in confirmation email to the site admin.
		 */
		private function send_optin_confirmation_email() {
			$response = wp_safe_remote_post(
				'https://tracking.zorem.com/wp-json/zorem-usage/v1/send-optin-email',
				array(
					'method'   => 'POST',
					'timeout'  => 15,
					'blocking' => true,
					'headers'  => array(
						'Content-Type' => 'application/json',
						'User-Agent'   => 'zoremTracker/' . md5( esc_url_raw( home_url( '/' ) ) ) . ';',
					),
					'body' => wp_json_encode( array(
						'to'              => get_option( 'admin_email' ),
						'plugin_name'     => $this->plugin_name,
						'site_url'        => home_url(),
						'logo_url'        => plugin_dir_url( __FILE__ ) . 'assets/images/logo-v1.png',
					) ),
				)
			);
		}
	}
}

// Outside the class check: works also when an older copy of WC_Trackers loaded first.
require_once __DIR__ . '/class-zorem-tracking-preferences.php';

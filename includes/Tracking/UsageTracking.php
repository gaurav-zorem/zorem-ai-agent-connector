<?php
/**
 * Zorem usage tracking: asks once, sends nothing without a yes.
 *
 * @package AiAgentOs
 */

declare( strict_types=1 );

namespace AiAgentOs\Tracking;

use AiAgentOs\Admin\AdminMenu;
use AiAgentOs\Agents\AgentRepository;
use AiAgentOs\Core\Capabilities;
use AiAgentOs\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Connects the shared library in zorem-tracking/ to this plugin. The popup shows
 * on this plugin's own screen until an administrator answers it.
 */
final class UsageTracking {

	/**
	 * Plugin name, exactly as registered on tracking.zorem.com.
	 */
	private const NAME = 'Zorem Agents OS';

	/**
	 * Plugin slug, as registered on tracking.zorem.com.
	 */
	private const SLUG = 'zorem-ai-agent-connector';

	/**
	 * Plugin ID on tracking.zorem.com. Set once registered; the library never sends it.
	 */
	private const PLUGIN_ID = '';

	/**
	 * Prefix of every option the library stores: the slug with underscores.
	 */
	public const OPTION_PREFIX = 'zorem_ai_agent_connector_';

	/**
	 * The library's weekly event.
	 */
	public const EVENT = 'zorem_usage_data_zorem_ai_agent_connector';

	/**
	 * Settings.
	 *
	 * @var Settings
	 */
	private Settings $settings;

	/**
	 * Agent repository.
	 *
	 * @var AgentRepository
	 */
	private AgentRepository $agents;

	/**
	 * The library's object for this plugin.
	 *
	 * @var UsageTracker|null
	 */
	private ?UsageTracker $tracker = null;

	/**
	 * Constructor.
	 *
	 * @param Settings        $settings Settings.
	 * @param AgentRepository $agents   Agent repository.
	 */
	public function __construct( Settings $settings, AgentRepository $agents ) {
		$this->settings = $settings;
		$this->agents   = $agents;
	}

	/**
	 * Load the library and register hooks. On every request: the weekly report runs from cron.
	 */
	public function register(): void {
		// Before the library's own handlers: only an administrator answers for the whole site.
		add_action( 'admin_init', array( $this, 'guard_answer' ), 0 );

		require_once AI_AGENT_OS_PATH . 'zorem-tracking/zorem-tracking.php';

		// An older copy loaded first by another Zorem plugin may not fit this plugin's subclass: then nothing is tracked, and nothing breaks.
		if ( ! self::library_fits() ) {
			return;
		}

		// Own object, not WC_Trackers::get_instance(): that one belongs to whichever Zorem plugin loads first.
		$this->tracker = new UsageTracker(
			self::NAME,
			self::SLUG,
			'1',
			'top-level',
			'A custom top-level admin menu (admin.php)',
			'',
			AdminMenu::MENU_SLUG,
			self::PLUGIN_ID
		);

		// The library loads its files on every admin screen, and prints the popup without checking who is looking.
		remove_action( 'admin_enqueue_scripts', array( $this->tracker, 'enqueue_plugin_styles' ) );
		remove_action( 'admin_notices', array( $this->tracker, 'load_admin_page' ) );
		// Older copies of the library, loaded first by another Zorem plugin, print it on init instead.
		remove_action( 'init', array( $this->tracker, 'load_admin_page' ) );

		// Last, so the slug the popup's script reads is this plugin's even when another Zorem plugin loads it too.
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ), 99 );
		add_action( 'admin_footer', array( $this, 'popup' ) );

		// Late: other Zorem plugins write their own settings into every plugin's data.
		add_filter( 'zorem_tracking_data', array( $this, 'add_settings' ), 999 );
	}

	/**
	 * Whether the loaded WC_Trackers class is one this plugin's subclass can use.
	 *
	 * Whichever Zorem plugin loads first defines the class; an older copy may
	 * lack a property or method used here, or take other constructor arguments.
	 */
	public static function library_fits(): bool {
		if ( ! class_exists( 'WC_Trackers', false ) ) {
			return false;
		}

		foreach ( array( 'plugin_name', 'plugin_slug', 'plugin_slug_with_hyphens', 'setting_page_type', 'setting_page_location', 'parent_menu_type', 'menu_slug', 'user_id' ) as $property ) {
			if ( ! property_exists( 'WC_Trackers', $property ) ) {
				return false;
			}
		}

		foreach ( array( 'get_all_plugins', 'ast_activate_usage_data_fun', 'ast_skip_usage_data_fun', 'send_tracking_data', 'enqueue_plugin_styles', 'load_admin_page' ) as $method ) {
			if ( ! method_exists( 'WC_Trackers', $method ) ) {
				return false;
			}
		}

		$reflection = new \ReflectionClass( 'WC_Trackers' );

		if ( $reflection->isFinal() ) {
			return false;
		}

		$constructor = $reflection->getConstructor();

		return null !== $constructor && $constructor->isPublic() && 8 === $constructor->getNumberOfParameters();
	}

	/**
	 * The two answers to the popup, as admin-ajax actions.
	 *
	 * @return array<int, string>
	 */
	public static function answer_actions(): array {
		return array(
			self::OPTION_PREFIX . 'activate_usage_data',
			self::OPTION_PREFIX . 'skip_usage_data',
		);
	}

	/**
	 * Refuse an answer to the popup from anyone but an administrator.
	 *
	 * The library checks a nonce but no capability, so anyone who could open
	 * this plugin's screen could decide what the whole site shares with Zorem.
	 * Runs on admin_init, priority 0, before admin-ajax calls the library.
	 */
	public function guard_answer(): void {
		if ( ! wp_doing_ajax() ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.CSRF.NonceVerification -- Only reads which action is asked for, to refuse it.
		$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';

		if ( in_array( $action, self::answer_actions(), true ) && ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}
	}

	/**
	 * Whether the popup shows: this plugin's screen, an administrator, not answered yet.
	 */
	private function is_due(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.CSRF.NonceVerification -- Read-only: which screen is showing.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

		return AdminMenu::MENU_SLUG === $page
			&& current_user_can( Capabilities::MANAGE )
			&& current_user_can( 'manage_options' )
			&& ! get_option( self::OPTION_PREFIX . 'usage_data_selector' );
	}

	/**
	 * Load the popup's stylesheet and script where it shows.
	 */
	public function enqueue(): void {
		if ( $this->is_due() && null !== $this->tracker ) {
			$url = AI_AGENT_OS_URL . 'zorem-tracking/assets/';

			// This plugin's own copy, in place of one another Zorem plugin loaded: older scripts need BlockUI, and without it neither button works.
			wp_deregister_style( 'plugin-css' );
			wp_deregister_script( 'plugin-js' );
			wp_enqueue_style( 'plugin-css', $url . 'css/style.css', array(), AI_AGENT_OS_VERSION );
			wp_enqueue_script( 'plugin-js', $url . 'js/main.js', array( 'jquery' ), AI_AGENT_OS_VERSION, true );
			wp_localize_script( 'plugin-js', 'zorem_tracking_data', array( 'plugin_slug_with_hyphens' => $this->tracker->plugin_slug_with_hyphens ) );

			// The library's box is larger than a phone screen, which hides its buttons.
			wp_add_inline_style( 'plugin-css', '#aaos-usage-popup .popupwrapper { overflow-y: auto; } @media ( max-width: 600px ) { #aaos-usage-popup .ud-box-container { box-sizing: border-box; width: auto; margin-left: 16px; margin-right: 16px; } }' );
		}
	}

	/**
	 * Print the popup.
	 *
	 * This plugin's own copy of the library's box (zorem-tracking/views/, never
	 * edited), with the same ids, classes and form fields so the library's
	 * script and handlers work unchanged. Two differences: both boxes start
	 * unticked, so nothing is shared without a tick, and the text says what is
	 * sent, the admin email address and the site address included.
	 */
	public function popup(): void {
		if ( ! $this->is_due() || null === $this->tracker ) {
			return;
		}

		$slug = (string) $this->tracker->plugin_slug_with_hyphens;
		?>
		<div id="aaos-usage-popup">
			<div class="zorem-layout popupwrapper" style="text-align: left !important;">
				<div id="ast_usagedata_connect" class="ud-box-container">
					<div class="ud-content">
						<h2>
							<?php
							/* translators: %s: plugin name. */
							echo esc_html( sprintf( __( 'Help us improve %s', 'zorem-ai-agent-connector' ), AI_AGENT_OS_NAME ) );
							?>
						</h2>
						<p><?php esc_html_e( 'Choose what you share with Zorem. Nothing is sent unless you tick a box below, and you can stop at any time.', 'zorem-ai-agent-connector' ); ?></p>
						<p>
							<?php
							echo esc_html(
								sprintf(
									/* translators: 1: the site's admin email address, 2: the site address. */
									__( 'Either choice sends this site\'s admin email address (%1$s) and site address (%2$s) to zorem.com. Basic site information adds your WordPress, PHP and database versions, language, server settings, theme, active plugins, the store\'s currency and country, and this plugin\'s on/off settings, once a week. No customer or order information is sent.', 'zorem-ai-agent-connector' ),
									(string) get_option( 'admin_email' ),
									home_url()
								)
							);
							?>
						</p>
						<p style="margin-bottom: 0;">
							<a href="https://www.zorem.com/plugins-usage-tracking/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'What we collect and how we use it', 'zorem-ai-agent-connector' ); ?></a>
						</p>
					</div>
					<form id="usage_data_form" action="" method="POST">
						<ul class="ud-checkbox">
							<li>
								<label for="<?php echo esc_attr( $slug ); ?>_optin_email_notification">
									<input type="hidden" name="<?php echo esc_attr( $slug ); ?>_optin_email_notification" value="0">
									<input type="checkbox" id="<?php echo esc_attr( $slug ); ?>_optin_email_notification" name="<?php echo esc_attr( $slug ); ?>_optin_email_notification" value="1">
									<span class="label"><?php esc_html_e( 'Email me about security and feature updates (sends the admin email address and site address)', 'zorem-ai-agent-connector' ); ?></span>
								</label>
							</li>
							<li>
								<label for="<?php echo esc_attr( $slug ); ?>_enable_usage_data">
									<input type="hidden" name="<?php echo esc_attr( $slug ); ?>_enable_usage_data" value="0">
									<input type="checkbox" id="<?php echo esc_attr( $slug ); ?>_enable_usage_data" name="<?php echo esc_attr( $slug ); ?>_enable_usage_data" value="1">
									<span class="label"><?php esc_html_e( 'Share basic site information each week (with the admin email address and site address)', 'zorem-ai-agent-connector' ); ?></span>
								</label>
							</li>
						</ul>
						<div class="ud-actions">
							<input type="hidden" name="action" value="<?php echo esc_attr( $slug ); ?>_activate_usage_data">
							<?php wp_nonce_field( $slug . '_usage_data_form', $slug . '_usage_data_form_nonce' ); ?>
							<button class="button button-primary submit_usage_data" tabindex="1" type="submit" disabled><?php esc_html_e( 'Allow & Continue', 'zorem-ai-agent-connector' ); ?></button>
							<button id="<?php echo esc_attr( $slug ); ?>_ud_skip_activation" class="button button-secondary skip_usage_data" tabindex="2" type="button"><?php esc_html_e( 'Skip', 'zorem-ai-agent-connector' ); ?></button>
						</div>
					</form>
					<form id="skip_usage_data_form" action="" method="POST">
						<input type="hidden" name="action" value="<?php echo esc_attr( $slug ); ?>_skip_usage_data">
						<?php wp_nonce_field( $slug . '_usage_skip_form', $slug . '_usage_skip_form_nonce' ); ?>
					</form>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Add this plugin's settings to its own report. The tracking website keeps
	 * the site details only when this part is present. On/off choices only:
	 * never a token, an address or anything the agent did.
	 *
	 * @param mixed $data Report about to be sent, by this or another Zorem plugin.
	 * @return mixed
	 */
	public function add_settings( $data ) {
		if ( ! is_array( $data ) || self::SLUG !== ( $data['plugin_slug'] ?? '' ) ) {
			return $data;
		}

		unset( $data['settings'] );

		if ( 1 !== (int) get_option( self::OPTION_PREFIX . 'enable_usage_data', 0 ) ) {
			return $data;
		}

		$agent = $this->agents->get();

		$data['settings'] = array(
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Array key in the report, not a database query.
			'meta_key'      => 'agents_os_free_settings',
			'settings_data' => array(
				'destructive_tools' => self::choice( 'Delete tools', null !== $agent && $agent->allows_destructive() ),
				'grok_sign_in'      => self::choice( 'Grok sign-in', $this->settings->bool( 'oauth_grok_registration' ) ),
				'delete_on_removal' => self::choice( 'Delete all data when uninstalling', $this->settings->bool( 'delete_data_on_uninstall' ) ),
			),
		);

		return $data;
	}

	/**
	 * One on/off choice, as the tracking website expects it.
	 *
	 * @param string $label Name shown on the tracking website.
	 * @param bool   $on    Whether it is on.
	 * @return array{label: string, value: string}
	 */
	private static function choice( string $label, bool $on ): array {
		return array(
			'label' => $label,
			'value' => $on ? 'yes' : 'no',
		);
	}
}

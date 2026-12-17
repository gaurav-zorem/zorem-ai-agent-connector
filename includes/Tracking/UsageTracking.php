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
		require_once AI_AGENT_OS_PATH . 'zorem-tracking/zorem-tracking.php';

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
	 * Whether the popup shows: this plugin's screen, someone who manages it, not answered yet.
	 */
	private function is_due(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.CSRF.NonceVerification -- Read-only: which screen is showing.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

		return AdminMenu::MENU_SLUG === $page
			&& current_user_can( Capabilities::MANAGE )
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
	 * Print the library's popup.
	 */
	public function popup(): void {
		if ( $this->is_due() && null !== $this->tracker ) {
			echo '<div id="aaos-usage-popup">';
			$this->tracker->usage_data_signup_box();
			echo '</div>';
		}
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

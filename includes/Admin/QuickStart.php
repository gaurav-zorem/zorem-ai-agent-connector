<?php
/**
 * The quick start shown after activation.
 *
 * @package AiAgentOs
 */

declare( strict_types=1 );

namespace AiAgentOs\Admin;

defined( 'ABSPATH' ) || exit;

use AiAgentOs\Core\Capabilities;

/**
 * Five short steps that open once, right after the plugin is activated.
 *
 * Its own page under the Agents OS menu, hidden from the menu, opened again
 * from the "Quick start" link in the plugin's header. The steps come from
 * `Guide\HowItWorks`, the same guide Zorem Agents OS Pro gives its agents as
 * the "How Agents OS works" skill. Moving between steps changes nothing on
 * the site and does not reload the page.
 */
final class QuickStart {

	/** The page's slug. */
	public const SLUG = 'ai-agent-os-quick-start';

	/** Option: set on activation; the next admin page opens the quick start. */
	public const DUE_OPTION = 'ai_agent_os_quick_start_due';

	/**
	 * Whether the page was registered on this request.
	 *
	 * @var bool
	 */
	private static $registered = false;

	/**
	 * The page's hook suffix.
	 *
	 * @var string
	 */
	private $hook_suffix = '';

	/**
	 * Open the quick start on the next admin page.
	 */
	public static function mark_due(): void {
		update_option( self::DUE_OPTION, 1, false );
	}

	/**
	 * The page's address.
	 */
	public static function url(): string {
		return admin_url( 'admin.php?page=' . self::SLUG );
	}

	/**
	 * Whether the page exists on this request (the plugin is unlocked).
	 */
	public static function is_registered(): bool {
		return self::$registered;
	}

	/**
	 * Hook in.
	 */
	public function register(): void {
		self::$registered = true;

		add_action( 'admin_menu', array( $this, 'add_page' ), 30 );
		add_action( 'admin_head', array( $this, 'hide_page' ) );
		add_action( 'admin_init', array( $this, 'maybe_redirect' ), 20 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * The page, kept out of the menu.
	 */
	public function add_page(): void {
		$this->hook_suffix = (string) add_submenu_page(
			AdminMenu::MENU_SLUG,
			__( 'Quick start', 'zorem-ai-agent-connector' ),
			__( 'Quick start', 'zorem-ai-agent-connector' ),
			Capabilities::MANAGE,
			self::SLUG,
			array( $this, 'render' )
		);
	}

	/**
	 * Keep the page out of the menu.
	 *
	 * Done once WordPress has checked access to the page: removed earlier,
	 * the page itself would no longer open.
	 */
	public function hide_page(): void {
		remove_submenu_page( AdminMenu::MENU_SLUG, self::SLUG );
	}

	/**
	 * After activation, open the quick start once.
	 *
	 * Not when several plugins were activated at once, not on AJAX or network
	 * screens, and not while the person is already on one of this plugin's
	 * screens (such as the License tab right after activating a license).
	 */
	public function maybe_redirect(): void {
		if ( ! get_option( self::DUE_OPTION ) || wp_doing_ajax() || is_network_admin() || ! current_user_can( Capabilities::MANAGE ) ) {
			return;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended, WordPress.CSRF.NonceVerification -- Read-only: which screen this is.
		$page  = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		$multi = isset( $_GET['activate-multi'] );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended, WordPress.CSRF.NonceVerification

		if ( $multi ) {
			delete_option( self::DUE_OPTION );

			return;
		}

		if ( 0 === strpos( $page, 'ai-agent-os' ) ) {
			return;
		}

		delete_option( self::DUE_OPTION );

		wp_safe_redirect( self::url() );
		exit;
	}

	/**
	 * Styles and script, on this page only.
	 *
	 * @param string $hook_suffix Current admin page.
	 */
	public function enqueue( string $hook_suffix ): void {
		if ( '' === $this->hook_suffix || $hook_suffix !== $this->hook_suffix ) {
			return;
		}

		$zui_url  = AI_AGENT_OS_URL . 'assets/zui/';
		$zui_file = AI_AGENT_OS_PATH . 'assets/zui/VERSION';
		$zui_ver  = is_readable( $zui_file ) ? trim( (string) file_get_contents( $zui_file ) ) : AI_AGENT_OS_VERSION; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file inside the plugin.

		wp_enqueue_style( 'zui', $zui_url . 'css/zui.css', array(), $zui_ver );
		wp_enqueue_style( 'zui-note', $zui_url . 'css/components/note.css', array( 'zui' ), $zui_ver );
		wp_enqueue_style( 'ai-agent-os-quick-start', AI_AGENT_OS_URL . 'assets/css/quick-start.css', array( 'zui' ), self::asset_version( 'assets/css/quick-start.css' ) );
		wp_enqueue_script( 'ai-agent-os-quick-start', AI_AGENT_OS_URL . 'assets/js/quick-start.js', array(), self::asset_version( 'assets/js/quick-start.js' ), true );
		wp_localize_script(
			'ai-agent-os-quick-start',
			'aiAgentOsQuickStart',
			array(
				'copied' => __( 'Copied', 'zorem-ai-agent-connector' ),
				'copy'   => __( 'Copy', 'zorem-ai-agent-connector' ),
			)
		);
	}

	/**
	 * Version string for a plugin asset: plugin version plus file time.
	 *
	 * @param string $relative Path relative to the plugin root.
	 */
	private static function asset_version( string $relative ): string {
		$time = (int) @filemtime( AI_AGENT_OS_PATH . $relative ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- A missing file falls back to the plugin version.

		return AI_AGENT_OS_VERSION . ( $time > 0 ? '.' . $time : '' );
	}

	/**
	 * Where each step's button goes, and the agent's connection address.
	 *
	 * @return array{actions: array<string, array{label: string, url: string}>, address: string}
	 */
	private function links(): array {
		$base  = admin_url( 'admin.php?page=' . AdminMenu::MENU_SLUG . '&tab=' );
		$agent = $base . 'agent&section=';

		return array(
			'actions' => array(
				'agents'      => array(
					'label' => __( 'Open Agent', 'zorem-ai-agent-connector' ),
					'url'   => $base . 'agent',
				),
				'permissions' => array(
					'label' => __( 'Open Permissions', 'zorem-ai-agent-connector' ),
					'url'   => $agent . 'permissions',
				),
				'skills'      => array(
					'label' => __( 'Open Skills', 'zorem-ai-agent-connector' ),
					'url'   => $base . 'skills',
				),
				'connect'     => array(
					'label' => __( 'Open Connect', 'zorem-ai-agent-connector' ),
					'url'   => $agent . 'connect',
				),
			),
			'address' => (string) \AiAgentOs\Plugin::instance()->container()->get( \AiAgentOs\Mcp\AgentAddress::class )->url(),
		);
	}

	/**
	 * Render the page.
	 */
	public function render(): void {
		if ( ! current_user_can( Capabilities::MANAGE ) ) {
			wp_die( esc_html__( 'You do not have permission to manage Agents OS.', 'zorem-ai-agent-connector' ), 403 );
		}

		$ai_agent_os_qs_steps    = \AiAgentOs\Guide\HowItWorks::steps();
		$ai_agent_os_qs_links    = $this->links();
		$ai_agent_os_qs_replaced = false;
		$ai_agent_os_qs_home     = admin_url( 'admin.php?page=' . AdminMenu::MENU_SLUG );

		require AI_AGENT_OS_PATH . 'includes/Admin/Screen/quick-start.php';
	}
}

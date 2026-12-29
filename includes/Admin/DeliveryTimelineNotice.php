<?php
/**
 * Admin notice for Zorem Delivery Timeline, a free plugin on WordPress.org.
 *
 * @package AiAgentOs
 */

declare( strict_types=1 );

namespace AiAgentOs\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * "Show delivery dates before customers buy": one full-width admin notice.
 *
 * Shown on every admin screen except this plugin's own (Agents OS and the
 * Website Brain), only where WooCommerce runs, only to people who may install
 * or activate plugins, and only until Zorem Delivery Timeline is active. When
 * it is installed but switched off, the button activates it instead of
 * installing it. Dismissible per user (user meta).
 *
 * Built from ZUI's plugin-notice component (`.zui-pnotice`), which renders
 * outside `.zui-scope`, with assets/css/delivery-notice.css for the badge and
 * full width (house rule: full-width admin notices, aligned with WordPress's
 * own).
 */
final class DeliveryTimelineNotice {

	/** The plugin's slug on WordPress.org and its folder name. */
	public const SLUG = 'zorem-delivery-timeline-for-woocommerce';

	/** Its page on WordPress.org. */
	public const URL = 'https://wordpress.org/plugins/zorem-delivery-timeline-for-woocommerce/';

	/** User meta recording that this user dismissed the notice. */
	public const DISMISSED_META = 'ai_agent_os_delivery_timeline_notice_dismissed';

	/** AJAX action that dismisses it. */
	public const AJAX_ACTION = 'ai_agent_os_dismiss_delivery_timeline';

	/** Admin pages that belong to this plugin, where the notice never shows. */
	private const OWN_PAGES = array( AdminMenu::MENU_SLUG, 'zorem-agent-brain', 'zorem-agent-knowledgebase' );

	/**
	 * Register hooks.
	 */
	public function register(): void {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'admin_notices', array( $this, 'notice' ) );
		add_action( 'wp_ajax_' . self::AJAX_ACTION, array( $this, 'dismiss' ) );
	}

	/**
	 * Whether the current screen is one of this plugin's own.
	 */
	public static function on_own_screen(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.CSRF.NonceVerification -- Read-only: which screen is showing.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

		return in_array( $page, self::OWN_PAGES, true );
	}

	/**
	 * The plugin file of Zorem Delivery Timeline when installed, or an empty string.
	 */
	public static function installed_file(): string {
		// get_plugins() reads every plugin's header from disk: once per request is enough.
		static $found = null;

		if ( null !== $found ) {
			return $found;
		}

		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$found = '';

		foreach ( array_keys( get_plugins() ) as $file ) {
			if ( 0 === strpos( (string) $file, self::SLUG . '/' ) ) {
				$found = (string) $file;
				break;
			}
		}

		return $found;
	}

	/**
	 * What the button does now: 'install', 'activate', or '' when nothing is left to do.
	 */
	public static function action(): string {
		$file = self::installed_file();

		if ( '' === $file ) {
			return current_user_can( 'install_plugins' ) ? 'install' : '';
		}

		if ( is_plugin_active( $file ) ) {
			return '';
		}

		return current_user_can( 'activate_plugins' ) ? 'activate' : '';
	}

	/**
	 * Whether the notice should show to the current user on this screen.
	 */
	public function due(): bool {
		// Cheap checks first: most users may neither install nor activate plugins, and need no disk scan.
		if ( ! current_user_can( 'install_plugins' ) && ! current_user_can( 'activate_plugins' ) ) {
			return false;
		}

		if ( ! class_exists( 'WooCommerce' ) || is_network_admin() || self::on_own_screen() ) {
			return false;
		}

		if ( get_user_meta( get_current_user_id(), self::DISMISSED_META, true ) ) {
			return false;
		}

		// One notice of ours at a time: what is new goes first.
		return ! WhatsNewNotice::due() && '' !== self::action();
	}

	/**
	 * Load the styles and the dismiss script where the notice shows.
	 */
	public function enqueue(): void {
		if ( ! $this->due() ) {
			return;
		}

		wp_enqueue_style( 'zui-plugin-notice', AI_AGENT_OS_URL . 'assets/zui/css/components/plugin-notice.css', array(), AI_AGENT_OS_VERSION );
		wp_enqueue_style( 'ai-agent-os-delivery-notice', AI_AGENT_OS_URL . 'assets/css/delivery-notice.css', array( 'zui-plugin-notice' ), AI_AGENT_OS_VERSION );
		wp_enqueue_script( 'ai-agent-os-delivery-notice', AI_AGENT_OS_URL . 'assets/js/delivery-notice.js', array(), AI_AGENT_OS_VERSION, true );
		wp_localize_script(
			'ai-agent-os-delivery-notice',
			'aiAgentOsDeliveryNotice',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'action'  => self::AJAX_ACTION,
				'nonce'   => wp_create_nonce( self::AJAX_ACTION ),
			)
		);
	}

	/**
	 * Remember that this user dismissed the notice.
	 */
	public function dismiss(): void {
		check_ajax_referer( self::AJAX_ACTION, 'nonce' );

		if ( ! current_user_can( 'install_plugins' ) && ! current_user_can( 'activate_plugins' ) ) {
			wp_send_json_error( null, 403 );
		}

		update_user_meta( get_current_user_id(), self::DISMISSED_META, time() );

		wp_send_json_success();
	}

	/**
	 * Where the main button leads: WordPress's own install or activate screen, with its nonce.
	 *
	 * @param string $action 'install' or 'activate'.
	 */
	public static function button_url( string $action ): string {
		if ( 'activate' === $action ) {
			$file = self::installed_file();

			return wp_nonce_url( self_admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( $file ) ), 'activate-plugin_' . $file );
		}

		return wp_nonce_url( self_admin_url( 'update.php?action=install-plugin&plugin=' . self::SLUG ), 'install-plugin_' . self::SLUG );
	}

	/**
	 * The notice: full width, dismissible per user.
	 */
	public function notice(): void {
		if ( ! $this->due() ) {
			return;
		}

		$action = self::action();

		require_once AI_AGENT_OS_PATH . 'assets/zui/icons.php';
		?>
		<div class="zui-pnotice aaos-dtnotice" role="status" data-aaos-dtnotice>
			<span class="zui-pnotice__avatar aaos-dtnotice__avatar" aria-hidden="true"><?php \Zorem\UI\icon( 'truck' ); ?></span>
			<div class="zui-pnotice__body">
				<strong class="zui-pnotice__title">
					<span class="aaos-dtnotice__badge"><?php esc_html_e( 'New', 'zorem-ai-agent-connector' ); ?></span>
					<?php esc_html_e( 'Show delivery dates before customers buy', 'zorem-ai-agent-connector' ); ?>
				</strong>
				<p class="zui-pnotice__text"><?php esc_html_e( 'Zorem Delivery Timeline shows customers a clear "Get it by" delivery estimate on your product, cart and checkout pages, so they know when their order will arrive before they check out. Free on WordPress.org.', 'zorem-ai-agent-connector' ); ?></p>
				<div class="zui-pnotice__actions">
					<a class="zui-pnotice__btn" href="<?php echo esc_url( self::button_url( $action ) ); ?>">
						<?php echo esc_html( 'activate' === $action ? __( 'Activate plugin', 'zorem-ai-agent-connector' ) : __( 'Install free plugin', 'zorem-ai-agent-connector' ) ); ?>
					</a>
					<a class="zui-pnotice__btn zui-pnotice__btn--ghost" href="<?php echo esc_url( self::URL ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Learn more', 'zorem-ai-agent-connector' ); ?></a>
				</div>
			</div>
			<button type="button" class="zui-pnotice__close" data-aaos-dtnotice-dismiss aria-label="<?php esc_attr_e( 'Dismiss this notice', 'zorem-ai-agent-connector' ); ?>">&times;</button>
		</div>
		<?php
	}
}

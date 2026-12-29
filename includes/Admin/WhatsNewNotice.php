<?php
/**
 * One notice per new version: what is new, and what PRO adds.
 *
 * @package AiAgentOs
 */

declare( strict_types=1 );

namespace AiAgentOs\Admin;

use AiAgentOs\Core\Capabilities;

defined( 'ABSPATH' ) || exit;

/**
 * A full-width admin notice for the version that is running.
 *
 * Friendly on purpose: only on the Dashboard, Plugins and Updates screens, only
 * to people who can manage this plugin, and only when the running version has
 * something in highlights(). Dismissing it stores the version in user meta, so
 * it stays hidden until a later version has news. The Delivery Timeline notice
 * gives way to it, so there is never more than one of this plugin's notices on
 * a screen.
 */
final class WhatsNewNotice {

	/** User meta with the last version whose notice this user dismissed. */
	public const DISMISSED_META = 'ai_agent_os_whats_new_dismissed';

	/** AJAX action that dismisses it. */
	public const AJAX_ACTION = 'ai_agent_os_dismiss_whats_new';

	/** Admin screens it shows on. */
	private const SCREENS = array( 'index.php', 'plugins.php', 'update-core.php' );

	/**
	 * Register hooks.
	 */
	public function register(): void {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'admin_notices', array( $this, 'notice' ) );
		add_action( 'wp_ajax_' . self::AJAX_ACTION, array( $this, 'dismiss' ) );
	}

	/**
	 * What is new, by version. Add an entry for each release; a version without one shows no notice.
	 *
	 * @param string $version Plugin version.
	 * @return array<int, string> Up to three short lines.
	 */
	public static function highlights( string $version ): array {
		$news = array(
			'2.1' => array(
				__( 'Activity Log: see what your agent did in the last 7 days', 'zorem-ai-agent-connector' ),
				__( 'Knowledgebase: write facts for your agent to use in its answers', 'zorem-ai-agent-connector' ),
				__( 'Safer permissions, and fixes for connecting ChatGPT and desktop apps', 'zorem-ai-agent-connector' ),
			),
			'2.0' => array(
				__( 'Quick start: set up your agent and connect Claude or ChatGPT in five steps', 'zorem-ai-agent-connector' ),
				__( 'The approval popup shows which site you are connecting', 'zorem-ai-agent-connector' ),
				__( 'Security and privacy fixes', 'zorem-ai-agent-connector' ),
			),
			'1.7' => array(
				__( 'Connected AI apps see permission changes without reconnecting', 'zorem-ai-agent-connector' ),
				__( 'The Website Brain can read your custom post types', 'zorem-ai-agent-connector' ),
				__( 'Clearer descriptions on the Permissions page', 'zorem-ai-agent-connector' ),
			),
			'1.6' => array(
				__( 'Simpler Skills and Settings screens', 'zorem-ai-agent-connector' ),
				__( 'Apps you use regularly no longer ask for approval again after 90 days', 'zorem-ai-agent-connector' ),
			),
		);

		/**
		 * Filters what the "what's new" notice lists.
		 *
		 * @param array<int, string> $lines   Short lines; empty for no notice.
		 * @param string             $version Plugin version.
		 */
		return array_values( array_filter( (array) apply_filters( 'ai_agent_os_whats_new', $news[ $version ] ?? array(), $version ), 'is_string' ) );
	}

	/**
	 * Whether the notice should show to the current user on this screen.
	 */
	public static function due(): bool {
		global $pagenow;

		if ( ! in_array( (string) $pagenow, self::SCREENS, true ) || is_network_admin() ) {
			return false;
		}

		// index.php?page=… is another plugin's screen, not the Dashboard.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.CSRF.NonceVerification -- Read-only: which screen is showing.
		if ( isset( $_GET['page'] ) || ! current_user_can( Capabilities::MANAGE ) ) {
			return false;
		}

		return AI_AGENT_OS_VERSION !== get_user_meta( get_current_user_id(), self::DISMISSED_META, true )
			&& array() !== self::highlights( AI_AGENT_OS_VERSION );
	}

	/**
	 * Load the styles and the dismiss script where the notice shows.
	 */
	public function enqueue(): void {
		if ( ! self::due() ) {
			return;
		}

		wp_enqueue_style( 'zui-plugin-notice', AI_AGENT_OS_URL . 'assets/zui/css/components/plugin-notice.css', array(), AI_AGENT_OS_VERSION );
		wp_enqueue_style( 'ai-agent-os-whats-new', AI_AGENT_OS_URL . 'assets/css/whats-new.css', array( 'zui-plugin-notice' ), AI_AGENT_OS_VERSION );
		wp_enqueue_script( 'ai-agent-os-whats-new', AI_AGENT_OS_URL . 'assets/js/whats-new.js', array(), AI_AGENT_OS_VERSION, true );
		wp_localize_script(
			'ai-agent-os-whats-new',
			'aiAgentOsWhatsNew',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'action'  => self::AJAX_ACTION,
				'nonce'   => wp_create_nonce( self::AJAX_ACTION ),
			)
		);
	}

	/**
	 * Remember that this user dismissed the notice of this version.
	 */
	public function dismiss(): void {
		check_ajax_referer( self::AJAX_ACTION, 'nonce' );

		if ( ! current_user_can( Capabilities::MANAGE ) ) {
			wp_send_json_error( null, 403 );
		}

		update_user_meta( get_current_user_id(), self::DISMISSED_META, AI_AGENT_OS_VERSION );

		wp_send_json_success();
	}

	/**
	 * The notice: full width, dismissible per user and version.
	 */
	public function notice(): void {
		if ( ! self::due() ) {
			return;
		}

		require_once AI_AGENT_OS_PATH . 'assets/zui/icons.php';
		?>
		<div class="zui-pnotice aaos-whatsnew" role="status" data-aaos-whatsnew>
			<span class="zui-pnotice__avatar" aria-hidden="true"><?php \Zorem\UI\icon( 'sparkles' ); ?></span>
			<div class="zui-pnotice__body">
				<strong class="zui-pnotice__title">
					<?php
					/* translators: %s: plugin version. */
					echo esc_html( sprintf( __( 'New in Zorem Agents OS %s', 'zorem-ai-agent-connector' ), AI_AGENT_OS_VERSION ) );
					?>
				</strong>
				<ul class="aaos-whatsnew__list">
					<?php foreach ( self::highlights( AI_AGENT_OS_VERSION ) as $line ) : ?>
						<li><?php echo esc_html( $line ); ?></li>
					<?php endforeach; ?>
				</ul>
				<p class="zui-pnotice__text aaos-whatsnew__pro">
					<strong><?php esc_html_e( 'Zorem Agents OS Pro adds:', 'zorem-ai-agent-connector' ); ?></strong>
					<?php esc_html_e( 'unlimited agents and skills, up to a year of Activity Log history, email and Slack alerts, and approvals.', 'zorem-ai-agent-connector' ); ?>
				</p>
				<div class="zui-pnotice__actions">
					<a class="zui-pnotice__btn" href="<?php echo esc_url( admin_url( 'admin.php?page=' . AdminMenu::MENU_SLUG ) ); ?>"><?php esc_html_e( 'Open Agents OS', 'zorem-ai-agent-connector' ); ?></a>
					<a class="zui-pnotice__btn zui-pnotice__btn--ghost" href="<?php echo esc_url( admin_url( 'admin.php?page=' . AdminMenu::MENU_SLUG . '&tab=go-pro' ) ); ?>"><?php esc_html_e( 'See what PRO adds', 'zorem-ai-agent-connector' ); ?></a>
				</div>
			</div>
			<button type="button" class="zui-pnotice__close" data-aaos-whatsnew-dismiss aria-label="<?php esc_attr_e( 'Dismiss this notice', 'zorem-ai-agent-connector' ); ?>">&times;</button>
		</div>
		<?php
	}
}

<?php
/**
 * The "Upgrade to PRO" banner under the tabs: full width, always shown, not dismissible.
 *
 * Built on ZUI's plugin-notice component (`.zui-pnotice`); the extra layout is
 * `aaos-promo*` in admin.css. The code copies on click through admin.js.
 *
 * @package AiAgentOs
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/locked.php';

$ai_agent_os_promo_code = 'AOS20';

$ai_agent_os_promo_svg = static function ( string $paths ): void {
	echo '<svg class="zui-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $paths . '</svg>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG paths written below.
};

// Versions: the Skills and Activity Log tabs talk about their own feature, every other tab about PRO in general.
$ai_agent_os_promo_icon_agents  = '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>';
$ai_agent_os_promo_icon_support = '<path d="M3 18v-6a9 9 0 0 1 18 0v6"/><path d="M21 19a2 2 0 0 1-2 2h-1v-6h3zM3 19a2 2 0 0 0 2 2h1v-6H3z"/>';

$ai_agent_os_promo_versions = array(
	'general'  => array(
		'title'    => __( 'Get more from your AI agents with Agent OS PRO', 'zorem-ai-agent-connector' ),
		'content'  => 'upgrade-banner',
		'features' => array(
			array( __( 'Unlimited agents', 'zorem-ai-agent-connector' ), $ai_agent_os_promo_icon_agents ),
			array( __( 'Activity Log', 'zorem-ai-agent-connector' ), '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8"/>' ),
			array( __( 'Plugin, SEO and site-building tools', 'zorem-ai-agent-connector' ), '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94z"/>' ),
			array( __( 'Priority support', 'zorem-ai-agent-connector' ), $ai_agent_os_promo_icon_support ),
		),
	),
	'activity' => array(
		'title'    => __( 'See everything your agents do with the Activity Log in Agent OS PRO', 'zorem-ai-agent-connector' ),
		'content'  => 'upgrade-banner-activity',
		'features' => array(
			array( __( 'Every call your agents make', 'zorem-ai-agent-connector' ), '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8"/>' ),
			array( __( 'Refused calls and why', 'zorem-ai-agent-connector' ), '<circle cx="12" cy="12" r="10"/><path d="m4.9 4.9 14.2 14.2"/>' ),
			array( __( 'Filters and CSV export', 'zorem-ai-agent-connector' ), '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 10l5 5 5-5M12 15V3"/>' ),
			array( __( 'Choose how long entries are kept', 'zorem-ai-agent-connector' ), '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>' ),
		),
	),
	'skills'   => array(
		'title'    => __( 'Teach your agents more with unlimited skills in Agent OS PRO', 'zorem-ai-agent-connector' ),
		'content'  => 'upgrade-banner-skills',
		'features' => array(
			array( __( 'Unlimited skills', 'zorem-ai-agent-connector' ), '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/><path d="M12 7v6M9 10h6"/>' ),
			array( __( 'Different skills for each agent', 'zorem-ai-agent-connector' ), $ai_agent_os_promo_icon_agents ),
			array( __( 'Unlimited agents', 'zorem-ai-agent-connector' ), '<rect x="3" y="11" width="18" height="10" rx="2"/><circle cx="12" cy="5" r="2"/><path d="M12 7v4M8 16h.01M16 16h.01"/>' ),
			array( __( 'Priority support', 'zorem-ai-agent-connector' ), $ai_agent_os_promo_icon_support ),
		),
	),
);

// The tab open on load; admin.js swaps the version when another tab is opened.
$ai_agent_os_promo_shown = ( isset( $ai_agent_os_active_tab ) && isset( $ai_agent_os_promo_versions[ $ai_agent_os_active_tab ] ) ) ? $ai_agent_os_active_tab : 'general';
?>
<?php // Not on the Go PRO tab, which is itself the upgrade page; admin.js hides and shows it as tabs change. ?>
<div class="zui-pnotice aaos-promo" data-aaos-coupon-box<?php echo ( isset( $ai_agent_os_active_tab ) && 'go-pro' === $ai_agent_os_active_tab ) ? ' hidden' : ''; ?>>
	<div class="aaos-promo__tile">
		<span class="aaos-promo__eyebrow"><?php esc_html_e( 'Upgrade', 'zorem-ai-agent-connector' ); ?></span>
		<span class="aaos-promo__big">20<small>%</small></span>
		<span class="aaos-promo__sub"><?php esc_html_e( 'off Agent OS PRO', 'zorem-ai-agent-connector' ); ?></span>
		<button type="button" class="aaos-promo__code" data-aaos-coupon="<?php echo esc_attr( $ai_agent_os_promo_code ); ?>"
			title="<?php esc_attr_e( 'Click to copy', 'zorem-ai-agent-connector' ); ?>">
			<span data-aaos-coupon-hint><?php echo esc_html( $ai_agent_os_promo_code ); ?><?php $ai_agent_os_promo_svg( '<rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>' ); ?></span>
			<span data-aaos-coupon-copied role="status" hidden><?php $ai_agent_os_promo_svg( '<path d="M20 6 9 17l-5-5"/>' ); ?><?php esc_html_e( 'Copied', 'zorem-ai-agent-connector' ); ?></span>
		</button>
	</div>
	<?php foreach ( $ai_agent_os_promo_versions as $ai_agent_os_promo_key => $ai_agent_os_promo_version ) : ?>
		<div class="aaos-promo__body" data-aaos-promo="<?php echo esc_attr( $ai_agent_os_promo_key ); ?>"<?php echo $ai_agent_os_promo_key === $ai_agent_os_promo_shown ? '' : ' hidden'; ?>>
			<strong class="aaos-promo__title"><?php echo esc_html( $ai_agent_os_promo_version['title'] ); ?></strong>
			<ul class="aaos-promo__features">
				<?php foreach ( $ai_agent_os_promo_version['features'] as $ai_agent_os_promo_feature ) : ?>
					<li><span class="aaos-promo__icon"><?php $ai_agent_os_promo_svg( $ai_agent_os_promo_feature[1] ); ?></span><?php echo esc_html( $ai_agent_os_promo_feature[0] ); ?></li>
				<?php endforeach; ?>
			</ul>
			<a class="zui-btn zui-btn-primary aaos-promo__btn" href="<?php echo esc_url( ai_agent_os_upgrade_url( $ai_agent_os_promo_version['content'] ) ); ?>" target="_blank" rel="noopener noreferrer" data-aaos-coupon-cta>
				<?php esc_html_e( 'Upgrade to PRO', 'zorem-ai-agent-connector' ); ?>
				<span aria-hidden="true">&rarr;</span>
			</a>
		</div>
	<?php endforeach; ?>

</div>

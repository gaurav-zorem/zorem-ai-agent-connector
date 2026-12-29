<?php
/**
 * Uninstall routine.
 *
 * Plugin data is destroyed only when the administrator opted in with the
 * "Delete data on uninstall" setting. The `manage_agent_os` capability is
 * removed unless something else on the site asks to keep it, through the
 * filter below, so uninstalling this plugin never locks administrators out of
 * a screen that is still there.
 *
 * Whatever the setting, scheduled tasks stop and every connect-flow credential
 * (access and refresh tokens) is deleted: nothing is left that could act once
 * the plugin is gone. On a network, every site is cleaned the same way.
 *
 * @package AiAgentOs
 */

declare( strict_types=1 );

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/zorem-ai-agent-connector.php';

/*
 * Messages from zorem.com: this plugin leaves, and the last Zorem plugin to go
 * removes what the library stored. Before the checks below, because none of it is
 * shared with Agents OS PRO.
 */
if ( is_readable( __DIR__ . '/includes/zorem-notices/loader.php' ) ) {
	require_once __DIR__ . '/includes/zorem-notices/loader.php';
}

// Only when the loader is there: some hosts' malware scanners delete its files.
if ( class_exists( 'Zorem_Notices', false ) ) {
	\AiAgentOs\Core\Activator::on_each_site(
		is_multisite(),
		static function (): void {
			\Zorem_Notices::uninstall( 'agents-os-free' ); // Same slug as in register().
		}
	);
}

/**
 * Filters whether this plugin's data survives its uninstall.
 *
 * Another active plugin may share this agent, its tokens, settings and tables.
 * Where one does, it returns true here and nothing below runs, so removing this
 * plugin does not take the other plugin's data with it.
 *
 * @param bool $preserve Whether to leave the data alone. Default false.
 */
if ( (bool) apply_filters( 'ai_agent_os_preserve_data_on_uninstall', false ) ) {
	return;
}

/*
 * A customer who upgraded to AI Agent OS PRO keeps their agents, tokens, app
 * sign-ins and settings: PRO reads the same rows, and so does the older free
 * AI Agent OS. So when another plugin is running this code (it defined
 * AI_AGENT_OS_FILE first), or PRO or the older free plugin is installed at
 * all, even switched off, nothing below runs. Older versions do not set the
 * filter above, and a switched-off plugin cannot.
 */
if ( ( defined( 'AI_AGENT_OS_FILE' ) && wp_normalize_path( (string) AI_AGENT_OS_FILE ) !== wp_normalize_path( __DIR__ . '/zorem-ai-agent-connector.php' ) ) || file_exists( WP_PLUGIN_DIR . '/ai-agent-os-pro/ai-agent-os-pro.php' ) || file_exists( WP_PLUGIN_DIR . '/ai-agent-os/ai-agent-os.php' ) ) {
	return;
}

/**
 * Uninstall from the current site.
 */
function ai_agent_os_uninstall_site(): void {
	global $wpdb;

	\AiAgentOs\Core\Cron::unschedule();

	/**
	 * Filters whether `manage_agent_os` survives this uninstall.
	 *
	 * The capability is not private to this plugin: anything else that uses it
	 * to decide who may administer the agent would lock administrators out if it
	 * disappeared from under them. Such a plugin returns true here instead of
	 * this plugin naming it.
	 *
	 * @param bool $keep Whether to leave the capability in place. Default false.
	 */
	$ai_agent_os_keep_cap = (bool) apply_filters( 'ai_agent_os_keep_manage_capability', false );

	// AI Shopping Assistant decides who may use its screens with the same capability, and cannot set the filter while it is switched off.
	if ( ! $ai_agent_os_keep_cap && ! file_exists( WP_PLUGIN_DIR . '/ai-shopping-assistant/ai-shopping-assistant.php' ) ) {
		\AiAgentOs\Core\Capabilities::revoke();
	}

	/*
	 * The shared Website Brain: this plugin leaves, and the Brain's data is
	 * removed only if no other Agent OS plugin is installed and the Brain's own
	 * "delete data on uninstall" setting is on (decision D-11). Uninstall runs
	 * after plugins_loaded, so the kit is loaded on demand.
	 *
	 * This plugin's own "Delete all data when uninstalling" switch also turns
	 * the Brain's on, so "all data" includes what the Brain stored, but only
	 * when this is the last plugin that bundles the Brain. While another one
	 * (AI Shopping Assistant) is installed the Brain stays, and its setting is
	 * left as that plugin's owner chose it: a flag set here would delete the
	 * Brain later, when that plugin is removed.
	 */
	if ( function_exists( 'zorem_agent_brain_load' ) ) {
		zorem_agent_brain_load();
	}

	if ( class_exists( \ZoremAgentBrain\V1\Brain::class ) ) {
		$ai_agent_os_own_settings = get_option( \AiAgentOs\Core\Settings::OPTION, array() );

		if ( is_array( $ai_agent_os_own_settings ) && ! empty( $ai_agent_os_own_settings['delete_data_on_uninstall'] ) && array() === \ZoremAgentBrain\V1\Brain::hosts()->other_installed_hosts( 'ai-agent-os' ) ) {
			\ZoremAgentBrain\V1\Settings::update( array( 'delete_data_on_uninstall' => true ) );
		}

		\ZoremAgentBrain\V1\Brain::uninstall_host( 'ai-agent-os' );
	}

	// Credentials go even when the data stays: an access or refresh token outliving the plugin is a door left open.
	$ai_agent_os_tokens = \AiAgentOs\Core\Installer::table( \AiAgentOs\Core\Installer::TABLE_OAUTH_TOKENS );
	$ai_agent_os_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $ai_agent_os_tokens ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Uninstall context.

	if ( $ai_agent_os_exists === $ai_agent_os_tokens ) {
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i', $ai_agent_os_tokens ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Uninstall context.
	}

	// The Activity Log promises seven days, and nothing is left to keep that promise. A history Agents OS PRO wrote stays.
	$ai_agent_os_log = \AiAgentOs\Core\Installer::table( \AiAgentOs\Core\Installer::TABLE_AUDIT );

	if ( $ai_agent_os_log === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $ai_agent_os_log ) ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Uninstall context.
		( new \AiAgentOs\Audit\ActivityRepository() )->clear();
	}

	$ai_agent_os_settings = get_option( \AiAgentOs\Core\Settings::OPTION, array() );

	if ( ! is_array( $ai_agent_os_settings ) || empty( $ai_agent_os_settings['delete_data_on_uninstall'] ) ) {
		return;
	}

	\AiAgentOs\Core\Installer::remove_agent_users();
	\AiAgentOs\Core\Installer::drop_tables();

	// Which notices each user closed.
	delete_metadata( 'user', 0, \AiAgentOs\Admin\WhatsNewNotice::DISMISSED_META, '', true );
	delete_metadata( 'user', 0, \AiAgentOs\Admin\DeliveryTimelineNotice::DISMISSED_META, '', true );

	/*
	 * Options and transients by prefix rather than from a list: a list is a second
	 * place every new option has to be remembered. Everything this plugin stores is
	 * under `ai_agent_os_`, a prefix it alone uses, except the answer to the usage
	 * tracking popup, whose prefix the shared library takes from the plugin's slug.
	 */
	foreach (
		array(
			'ai_agent_os_',
			'_transient_ai_agent_os_',
			'_transient_timeout_ai_agent_os_',
			\AiAgentOs\Tracking\UsageTracking::OPTION_PREFIX,
		) as $ai_agent_os_prefix
	) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Uninstall context; no API deletes options by prefix.
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
				$wpdb->esc_like( $ai_agent_os_prefix ) . '%'
			)
		);
	}

	wp_cache_flush();
}

\AiAgentOs\Core\Activator::on_each_site( is_multisite(), 'ai_agent_os_uninstall_site' );

// On a network, an agent account left on no site at all is removed from the network too.
\AiAgentOs\Core\Installer::remove_network_agent_users();

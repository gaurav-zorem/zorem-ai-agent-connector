<?php
/**
 * An agent's status as a merchant reads it: connected or not, switched off, expired.
 *
 * "Active" used to be the status of every switched-on agent, whether or not
 * any app had ever connected to it, so an agent nothing could use looked the
 * same as one in daily use. The status now answers the question people
 * actually ask of it: is an app connected?
 *
 * Connected means either of two things: an app is signed in right now (an
 * access or refresh token from the approval screen, neither used up nor
 * expired), or an app used the agent's own token in the last 24 hours
 * (ai_agent_os_recent_token_apps()). A token has no session, so recent use is the only sign of
 * such an app; a test call made with one therefore also reads as connected,
 * until a day passes or the token is replaced or revoked. An earlier version
 * counted any use in the last 7 days, and a later one none at all, which showed
 * apps in daily use as "Not connected".
 *
 * @package AiAgentOs
 */

defined( 'ABSPATH' ) || exit;

// The app-label helper (ai_agent_os_app_label()) lives in app-label.php.
require_once __DIR__ . '/app-label.php';

if ( ! function_exists( 'ai_agent_os_render_status' ) ) {
	/**
	 * Print an agent's status as one pill: "● Connected · Claude".
	 *
	 * The pill is the ZUI tooltip's trigger (`.zui-tooltip` with its bubble),
	 * so hovering or focusing it explains the status. An earlier layout put a
	 * separate help icon beside the pill and the app name on a line below,
	 * which looked scattered and made every row taller.
	 *
	 * Several apps are shown compactly so the pill keeps one short line in a
	 * table: the first two by name, then "+N" ("Grok, Claude +1"). The tooltip
	 * and the screen-reader label name every one.
	 *
	 * @param array{key: string, label: string, title: string} $status From ai_agent_os_agent_status().
	 * @param string                                           $app    The app(s) it is connected from, comma-separated ("Grok, Claude"), or ''.
	 */
	function ai_agent_os_render_status( array $status, string $app = '' ): void {
		$apps  = array_values( array_filter( array_map( 'trim', explode( ',', $app ) ) ) );
		$shown = implode( ', ', array_slice( $apps, 0, 2 ) );
		$more  = max( 0, count( $apps ) - 2 );
		$all   = implode( ', ', $apps );

		$spoken = '' !== $all
			/* translators: 1: status, e.g. "Connected"; 2: the apps, e.g. "Claude, Grok"; 3: what the status means. */
			? sprintf( __( '%1$s, via %2$s. %3$s', 'zorem-ai-agent-connector' ), $status['label'], $all, $status['title'] )
			/* translators: 1: status, e.g. "Not connected"; 2: what the status means. */
			: sprintf( __( '%1$s. %2$s', 'zorem-ai-agent-connector' ), $status['label'], $status['title'] );
		?>
		<span class="zui-tooltip aaos-agentstate" tabindex="0" role="img" aria-label="<?php echo esc_attr( $spoken ); ?>">
			<span class="aaos-pill aaos-pill--<?php echo esc_attr( $status['key'] ); ?>">
				<span class="aaos-pill__dot" aria-hidden="true"></span>
				<?php echo esc_html( $status['label'] ); ?>
				<?php if ( '' !== $shown ) : ?>
					<span class="aaos-pill__app"><?php echo esc_html( $shown ); ?></span>
				<?php endif; ?>
				<?php if ( $more > 0 ) : ?>
					<span class="aaos-pill__more">
						<?php
						/* translators: %d: how many more apps are connected. */
						echo esc_html( sprintf( __( '+%d', 'zorem-ai-agent-connector' ), $more ) );
						?>
					</span>
				<?php endif; ?>
			</span>
			<span class="zui-tooltip__bubble">
				<?php if ( count( $apps ) > 1 ) : ?>
					<strong class="aaos-agentstate__apps">
						<?php
						/* translators: %s: every connected app, e.g. "Grok, Claude, ChatGPT". */
						echo esc_html( sprintf( __( 'Connected apps: %s.', 'zorem-ai-agent-connector' ), $all ) );
						?>
					</strong>
				<?php endif; ?>
				<?php echo esc_html( $status['title'] ); ?>
				<span class="zui-tooltip__arrow"></span>
			</span>
		</span>
		<?php
	}
}

if ( ! function_exists( 'ai_agent_os_token_app_label' ) ) {
	/**
	 * The name of an app that uses the agent's token, from how it introduced itself.
	 *
	 * @param string $name App name, or '' when it gave none.
	 */
	function ai_agent_os_token_app_label( string $name ): string {
		return '' !== $name ? $name : __( 'App using a token', 'zorem-ai-agent-connector' );
	}
}

if ( ! function_exists( 'ai_agent_os_recent_token_apps' ) ) {
	/**
	 * The app that used the agent's own token in the last 24 hours, if any.
	 *
	 * This plugin stores when the token was last used, not by which app, so
	 * there is at most one entry and it has no name. An agent that is off or
	 * expired has none: its token is refused.
	 *
	 * @param \AiAgentOs\Agents\Agent $agent The agent.
	 * @return array<int, array{name: string, at: int}>
	 */
	function ai_agent_os_recent_token_apps( \AiAgentOs\Agents\Agent $agent ): array {
		$used = (string) $agent->get_token_last_used_at();
		$at   = '' === $used ? 0 : (int) strtotime( $used . ' UTC' );

		if ( ! $agent->is_active() || $at < time() - DAY_IN_SECONDS ) {
			return array();
		}

		return array(
			array(
				'name' => '',
				'at'   => $at,
			),
		);
	}
}

if ( ! function_exists( 'ai_agent_os_connected_apps' ) ) {
	/**
	 * The names of every app signed in as an agent, newest first, without repeats.
	 *
	 * @param array<string, array{client_id: string, last_at: string}> $grants One agent's entry from OAuthStore::signed_in_apps().
	 */
	function ai_agent_os_connected_apps( array $grants ): string {
		$names = array();

		foreach ( $grants as $grant ) {
			$names[] = ai_agent_os_app_label( (string) $grant['client_id'] );
		}

		return implode( ', ', array_unique( $names ) );
	}
}

if ( ! function_exists( 'ai_agent_os_render_app_chips' ) ) {
	/**
	 * Print the connected apps as small labelled chips, or a dash when there are none.
	 *
	 * Their own column on the agents list, and a line in the agent header,
	 * rather than squeezed into the status pill.
	 *
	 * @param array<string, array{client_id: string, last_at: string}> $grants     One agent's entry from OAuthStore::signed_in_apps().
	 * @param array<int, array{name: string, at: int}>                 $token_apps From ai_agent_os_recent_token_apps().
	 */
	function ai_agent_os_render_app_chips( array $grants, array $token_apps = array() ): void {
		$names = array();

		foreach ( $grants as $grant ) {
			$names[] = ai_agent_os_app_label( (string) $grant['client_id'] );
		}

		foreach ( $token_apps as $app ) {
			$names[] = ai_agent_os_token_app_label( $app['name'] );
		}

		$names = array_values( array_unique( $names ) );

		if ( array() === $names ) {
			echo '<span class="aaos-appchips__none" aria-label="' . esc_attr__( 'No app connected', 'zorem-ai-agent-connector' ) . '">—</span>';

			return;
		}
		?>
		<span class="aaos-appchips">
			<?php foreach ( $names as $ai_agent_os_chip ) : ?>
				<span class="aaos-appchip aaos-appchip--<?php echo esc_attr( sanitize_html_class( strtolower( $ai_agent_os_chip ) ) ); ?>">
					<span class="aaos-appchip__dot" aria-hidden="true"></span><?php echo esc_html( $ai_agent_os_chip ); ?>
				</span>
			<?php endforeach; ?>
		</span>
		<?php
	}
}

if ( ! function_exists( 'ai_agent_os_agent_status' ) ) {
	/**
	 * An agent's status: a key for styling, a label and a tooltip.
	 *
	 * @param \AiAgentOs\Agents\Agent                  $agent     The agent.
	 * @param array<int, true>                         $signed_in Agent ids an app is signed in as (OAuthStore::signed_in_agent_ids()).
	 * @param array<int, array{name: string, at: int}> $token_apps From ai_agent_os_recent_token_apps().
	 * @return array{key: string, label: string, title: string}
	 */
	function ai_agent_os_agent_status( \AiAgentOs\Agents\Agent $agent, array $signed_in, array $token_apps = array() ): array {
		$status = $agent->get_status();

		if ( 'active' === $status && $agent->is_expired() ) {
			$status = 'expired';
		}

		switch ( $status ) {
			case 'revoked':
				return array(
					'key'   => 'revoked',
					'label' => __( 'Switched off', 'zorem-ai-agent-connector' ),
					'title' => __( 'You switched this agent off, so no app can connect. Reactivate it on its Manage agent page to allow connections again.', 'zorem-ai-agent-connector' ),
				);

			case 'suspended':
				return array(
					'key'   => 'suspended',
					'label' => __( 'Suspended', 'zorem-ai-agent-connector' ),
					'title' => __( 'This agent is not active, so no app can connect.', 'zorem-ai-agent-connector' ),
				);

			case 'expired':
				return array(
					'key'   => 'expired',
					'label' => __( 'Expired', 'zorem-ai-agent-connector' ),
					'title' => __( 'Its end date has passed, so no app can connect. Extend it on the agent’s screen if it should keep working.', 'zorem-ai-agent-connector' ),
				);

			case 'pending':
				return array(
					'key'   => 'pending',
					'label' => __( 'Waiting for approval', 'zorem-ai-agent-connector' ),
					'title' => __( 'Proposed by another plugin. It does nothing until you approve it.', 'zorem-ai-agent-connector' ),
				);

			case 'rejected':
				return array(
					'key'   => 'rejected',
					'label' => __( 'Turned down', 'zorem-ai-agent-connector' ),
					'title' => __( 'You turned down this proposed agent.', 'zorem-ai-agent-connector' ),
				);
		}

		// "Allow agents to connect" is off in Settings: every call is refused, whoever is signed in.
		if ( ! ai_agent_os_service( \AiAgentOs\Core\Settings::class )->bool( 'mcp_enabled' ) ) {
			return array(
				'key'   => 'suspended',
				'label' => __( 'Connections off', 'zorem-ai-agent-connector' ),
				'title' => __( 'Connections are switched off for the whole site, so no app can use this agent. Turn them on under Settings.', 'zorem-ai-agent-connector' ),
			);
		}

		if ( isset( $signed_in[ $agent->get_id() ] ) ) {
			return array(
				'key'   => 'connected',
				'label' => __( 'Connected', 'zorem-ai-agent-connector' ),
				'title' => __( 'An AI app is signed in as this agent. Last used shows when it last called a tool.', 'zorem-ai-agent-connector' ),
			);
		}

		if ( array() !== $token_apps ) {
			return array(
				'key'   => 'connected',
				'label' => __( 'Connected', 'zorem-ai-agent-connector' ),
				'title' => __( 'An app used this agent’s token in the last 24 hours.', 'zorem-ai-agent-connector' ),
			);
		}

		$used = $agent->get_token_last_used_at();

		return array(
			'key'   => 'idle',
			'label' => __( 'Not connected', 'zorem-ai-agent-connector' ),
			'title' => ( null === $used || '' === $used )
				? __( 'Switched on, but no app has connected yet. Add its MCP address to your AI app and sign in, or issue a token on its Connect page for apps that cannot sign in.', 'zorem-ai-agent-connector' )
				: __( 'Switched on, but no app is signed in, and none used its token in the last 24 hours.', 'zorem-ai-agent-connector' ),
		);
	}
}

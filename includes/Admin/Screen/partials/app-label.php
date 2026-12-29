<?php
/**
 * The name people know a signed-in app by: Claude, ChatGPT, Grok.
 *
 * Used by the agent header and the Connect page.
 *
 * @package AiAgentOs
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'ai_agent_os_app_label' ) ) {
	/**
	 * The name people know a signed-in app by, from its OAuth client id (an https address).
	 *
	 * @param string $client_id OAuth client id.
	 */
	function ai_agent_os_app_label( string $client_id ): string {
		$name = ai_agent_os_service( \AiAgentOs\OAuth\OAuthStore::class )->app_name( $client_id );

		return '' === $name ? __( 'An app', 'zorem-ai-agent-connector' ) : $name;
	}
}

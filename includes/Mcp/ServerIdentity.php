<?php
/**
 * The name and description this site connects under.
 *
 * @package AiAgentOs
 */

declare( strict_types=1 );

namespace AiAgentOs\Mcp;

defined( 'ABSPATH' ) || exit;

/**
 * What an app and its user are told they are connecting to.
 *
 * One source for the approval popup, the sign-in metadata (`resource_name`)
 * and the MCP server's own details (`serverInfo`), so all three agree. Which
 * of them an app displays is the app's choice.
 */
final class ServerIdentity {

	/**
	 * Add the details the adapter has no setting for.
	 */
	public function register(): void {
		add_filter( 'rest_post_dispatch', array( $this, 'filter_response' ), 10, 3 );
	}

	/**
	 * The site's name, or its web address when it has none.
	 */
	public static function site_name(): string {
		$name = trim( wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES ) );

		return '' !== $name ? $name : (string) wp_parse_url( home_url(), PHP_URL_HOST );
	}

	/**
	 * The connector's name, e.g. "Agents OS — My Store".
	 */
	public static function name(): string {
		/* translators: %s: the site name. */
		return sprintf( __( 'Agents OS — %s', 'zorem-ai-agent-connector' ), self::site_name() );
	}

	/**
	 * One line on what the connection is for.
	 */
	public static function description(): string {
		return class_exists( 'WooCommerce' )
			? __( 'Manage your WordPress site, content, and WooCommerce store via AI assistants like Claude and ChatGPT.', 'zorem-ai-agent-connector' )
			: __( 'Manage your WordPress site and content via AI assistants like Claude and ChatGPT.', 'zorem-ai-agent-connector' );
	}

	/**
	 * Complete `serverInfo` in the answer to an app's first call.
	 *
	 * @param mixed            $response The response.
	 * @param \WP_REST_Server  $server   Server.
	 * @param \WP_REST_Request $request  Request.
	 * @return mixed
	 */
	public function filter_response( $response, $server, $request ) {
		unset( $server );

		if ( ! $response instanceof \WP_REST_Response || ! $request instanceof \WP_REST_Request || ! Routes::is_mcp_route( $request->get_route() ) ) {
			return $response;
		}

		$data   = $response->get_data();
		$result = is_array( $data ) ? ( $data['result'] ?? null ) : null;
		$info   = is_object( $result ) ? ( $result->serverInfo ?? null ) : ( is_array( $result ) ? ( $result['serverInfo'] ?? null ) : null ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The protocol's own name.

		if ( ! is_array( $info ) ) {
			return $response;
		}

		$info['title']       = self::name();
		$info['description'] = self::description();
		$info['websiteUrl']  = home_url( '/' );

		$icon = (string) get_site_icon_url( 192 );

		if ( '' !== $icon ) {
			$info['icons'] = array( array( 'src' => $icon ) );
		}

		if ( is_object( $result ) ) {
			$result->serverInfo = $info; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The protocol's own name.
		} else {
			$result['serverInfo'] = $info;
		}

		$data['result'] = $result;
		$response->set_data( $data );

		return $response;
	}
}

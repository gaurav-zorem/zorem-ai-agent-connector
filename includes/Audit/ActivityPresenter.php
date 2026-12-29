<?php
/**
 * Turns Activity Log rows into what the screen says.
 *
 * @package AiAgentOs
 */

declare( strict_types=1 );

namespace AiAgentOs\Audit;

use AiAgentOs\Agents\Agent;
use AiAgentOs\Agents\AgentRepository;
use AiAgentOs\Governance\AbilityInventory;
use AiAgentOs\Governance\AbilityLabels;
use AiAgentOs\Governance\Decision;
use AiAgentOs\Governance\RiskClassifier;

defined( 'ABSPATH' ) || exit;

/**
 * Turns Activity Log rows into plain words.
 *
 * A row holds slugs and numbers only, so a title, a name or a link is looked
 * up here, when an administrator opens the screen.
 */
final class ActivityPresenter {

	/**
	 * Every ability on the site.
	 *
	 * @var AbilityInventory
	 */
	private AbilityInventory $inventory;

	/**
	 * The agent's record.
	 *
	 * @var AgentRepository
	 */
	private AgentRepository $agents;

	/**
	 * Constructor.
	 *
	 * @param AbilityInventory $inventory Every ability on the site.
	 * @param AgentRepository  $agents    The agent's record.
	 */
	public function __construct( AbilityInventory $inventory, AgentRepository $agents ) {
		$this->inventory = $inventory;
		$this->agents    = $agents;
	}

	/**
	 * One row, ready to print. Nothing in it is escaped.
	 *
	 * @param array<string, mixed> $row A database row.
	 * @return array{day: string, time: string, title: string, why: string, level: string, level_label: string, tone: string, icon: string, result: string, agent: string, app: string, item: string, link: string}
	 */
	public function present( array $row ): array {
		$action  = (string) $row['action'];
		$outcome = (string) $row['outcome'];
		$level   = self::level( $row );
		$stamp   = (int) strtotime( (string) $row['created_at'] . ' UTC' );

		$tones = array(
			ActivityRecorder::OUTCOME_DONE    => array( 'worked', 'view' === $level || '' === $level ? 'eye' : ( 'delete' === $level ? 'trash-2' : 'edit' ), __( 'Done', 'zorem-ai-agent-connector' ) ),
			ActivityRecorder::OUTCOME_REFUSED => array( 'blocked', 'lock', __( 'Refused', 'zorem-ai-agent-connector' ) ),
			ActivityRecorder::OUTCOME_FAILED  => array( 'problem', 'alert-circle', __( 'Failed', 'zorem-ai-agent-connector' ) ),
		);

		list( $tone, $icon, $result ) = $tones[ $outcome ] ?? $tones[ ActivityRecorder::OUTCOME_FAILED ];
		list( $item, $link )          = self::item( (string) $row['object_type'], (int) $row['object_id'] );

		$levels = array(
			'view'   => __( 'View', 'zorem-ai-agent-connector' ),
			'change' => __( 'Change', 'zorem-ai-agent-connector' ),
			'delete' => __( 'Delete', 'zorem-ai-agent-connector' ),
		);

		return array(
			'day'         => self::day( $stamp ),
			'time'        => (string) wp_date( (string) get_option( 'time_format' ), $stamp ),
			'title'       => $this->title( $action ),
			'why'         => ActivityRecorder::OUTCOME_DONE === $outcome ? '' : self::why( $outcome, (string) $row['reason'] ),
			'level'       => $level,
			'level_label' => $levels[ $level ] ?? '',
			'tone'        => $tone,
			'icon'        => $icon,
			'result'      => $result,
			'agent'       => $this->agent_name( (int) $row['agent_id'] ),
			'app'         => (string) $row['client'],
			'item'        => $item,
			'link'        => $link,
		);
	}

	/**
	 * The tool, in words.
	 *
	 * @param string $action Ability name, '' for the connection itself.
	 */
	private function title( string $action ): string {
		if ( '' === $action ) {
			return __( 'Connection', 'zorem-ai-agent-connector' );
		}

		$ability = $this->inventory->get( $action );

		if ( $ability instanceof \WP_Ability ) {
			return AbilityLabels::ability( $action, (string) $ability->get_label() );
		}

		if ( 'unknown-tool' === $action ) {
			return __( 'Unknown tool', 'zorem-ai-agent-connector' );
		}

		// Gone since, with the plugin that added it: its name is all there is.
		$slash = strrpos( $action, '/' );

		return AbilityLabels::ability( $action, ucfirst( str_replace( array( '-', '_' ), ' ', false === $slash ? $action : substr( $action, $slash + 1 ) ) ) );
	}

	/**
	 * View, change or delete, or '' for a refused connection or an unknown tool.
	 *
	 * @param array<string, mixed> $row A database row.
	 */
	private static function level( array $row ): string {
		$context = json_decode( (string) $row['context'], true );
		$risk    = is_array( $context ) ? (string) ( $context['risk'] ?? '' ) : '';

		$levels = array(
			RiskClassifier::RISK_READ        => 'view',
			RiskClassifier::RISK_WRITE       => 'change',
			RiskClassifier::RISK_DESTRUCTIVE => 'delete',
		);

		return $levels[ $risk ] ?? '';
	}

	/**
	 * The heading an entry stands under: Today, Yesterday or the date, in the site's time.
	 *
	 * @param int $stamp Unix time.
	 */
	private static function day( int $stamp ): string {
		$day = wp_date( 'Y-m-d', $stamp );

		if ( wp_date( 'Y-m-d' ) === $day ) {
			return __( 'Today', 'zorem-ai-agent-connector' );
		}

		// Noon today less a day: midnight less 24 hours skips a day when the clocks change.
		$noon = ( new \DateTimeImmutable( 'today noon', wp_timezone() ) )->modify( '-1 day' );

		if ( $noon->format( 'Y-m-d' ) === $day ) {
			return __( 'Yesterday', 'zorem-ai-agent-connector' );
		}

		return (string) wp_date( (string) get_option( 'date_format' ), $stamp );
	}

	/**
	 * The agent's name, '' when no agent was known or it is gone.
	 *
	 * @param int $agent_id Agent id.
	 */
	private function agent_name( int $agent_id ): string {
		$agent = $agent_id > 0 ? $this->agents->get() : null;

		return $agent instanceof Agent && $agent->get_id() === $agent_id ? $agent->get_name() : '';
	}

	/**
	 * The item a call worked on, in words, with its admin link where there is one.
	 *
	 * @param string $type Item type, as ActivityRecorder stores it.
	 * @param int    $id   Item number.
	 * @return array{0: string, 1: string}
	 */
	private static function item( string $type, int $id ): array {
		if ( $id <= 0 ) {
			return array( '', '' );
		}

		switch ( $type ) {
			case 'post':
			case 'product':
				return self::post_item( $id );

			case 'order':
				return self::order_item( $id );

			case 'comment':
				/* translators: %d: comment number. */
				return array( sprintf( __( 'Comment #%d', 'zorem-ai-agent-connector' ), $id ), null === get_comment( $id ) ? '' : admin_url( 'comment.php?action=editcomment&c=' . $id ) );

			case 'term':
				$term = get_term( $id );

				if ( $term instanceof \WP_Term ) {
					$taxonomy = get_taxonomy( $term->taxonomy );

					return array( self::named( $taxonomy ? (string) $taxonomy->labels->singular_name : '', $term->name, $id ), (string) get_edit_term_link( $term ) );
				}
				break;

			case 'menu':
				$menu = wp_get_nav_menu_object( $id );

				if ( $menu instanceof \WP_Term ) {
					return array( self::named( __( 'Menu', 'zorem-ai-agent-connector' ), $menu->name, $id ), admin_url( 'nav-menus.php?action=edit&menu=' . $id ) );
				}
				break;

			case 'menu_item':
				/* translators: %d: menu item number. */
				return array( sprintf( __( 'Menu item #%d', 'zorem-ai-agent-connector' ), $id ), '' );

			case 'user':
				/* translators: %d: user number. */
				return array( sprintf( __( 'User #%d', 'zorem-ai-agent-connector' ), $id ), false === get_userdata( $id ) ? '' : admin_url( 'user-edit.php?user_id=' . $id ) );

			case 'customer':
				/* translators: %d: customer number. */
				return array( sprintf( __( 'Customer #%d', 'zorem-ai-agent-connector' ), $id ), '' );
		}

		// Deleted since, or never there.
		return array( '#' . $id, '' );
	}

	/**
	 * A post, page, product or any other content item.
	 *
	 * @param int $id Post id.
	 * @return array{0: string, 1: string}
	 */
	private static function post_item( int $id ): array {
		$post = get_post( $id );

		if ( ! $post instanceof \WP_Post ) {
			return array( '#' . $id, '' );
		}

		if ( 'shop_order' === $post->post_type ) {
			return self::order_item( $id );
		}

		$type  = get_post_type_object( $post->post_type );
		$title = trim( wp_strip_all_tags( html_entity_decode( $post->post_title, ENT_QUOTES, 'UTF-8' ) ) );

		return array(
			self::named( $type ? (string) $type->labels->singular_name : '', '' === $title ? __( '(no title)', 'zorem-ai-agent-connector' ) : $title, $id ),
			(string) get_edit_post_link( $id, 'raw' ),
		);
	}

	/**
	 * An order: its number and link, never whose it is.
	 *
	 * @param int $id Order id.
	 * @return array{0: string, 1: string}
	 */
	private static function order_item( int $id ): array {
		$order  = function_exists( 'wc_get_order' ) ? wc_get_order( $id ) : null;
		$known  = $order instanceof \WC_Order;
		$number = $known ? (string) $order->get_order_number() : (string) $id;

		return array(
			/* translators: %s: order number. */
			sprintf( __( 'Order #%s', 'zorem-ai-agent-connector' ), $number ),
			$known ? (string) $order->get_edit_order_url() : '',
		);
	}

	/**
	 * "Page: About us (#12)".
	 *
	 * @param string $type Kind of item, '' when unknown.
	 * @param string $name Its title.
	 * @param int    $id   Its number.
	 */
	private static function named( string $type, string $name, int $id ): string {
		if ( '' === $type ) {
			/* translators: 1: item title, 2: item number. */
			return sprintf( __( '%1$s (#%2$d)', 'zorem-ai-agent-connector' ), $name, $id );
		}

		/* translators: 1: kind of item, e.g. Page, 2: its title, 3: its number. */
		return sprintf( __( '%1$s: %2$s (#%3$d)', 'zorem-ai-agent-connector' ), $type, $name, $id );
	}

	/**
	 * Why a call was refused or failed, and what to do about it.
	 *
	 * Known reasons only: an error message can repeat what was sent, so only its code was kept.
	 *
	 * @param string $outcome Outcome.
	 * @param string $reason  Reason slug.
	 */
	private static function why( string $outcome, string $reason ): string {
		$sign_in = __( 'The app’s sign-in request was not complete. Connect the app again.', 'zorem-ai-agent-connector' );

		$known = array(
			Decision::NOT_GRANTED                => __( 'This tool is off for the agent. You can turn it on in Agent → Permissions.', 'zorem-ai-agent-connector' ),
			Decision::INVISIBLE_TOOL             => __( 'This site has no tool with that name, or the plugin it came from is switched off.', 'zorem-ai-agent-connector' ),
			Decision::GRANT_TOO_LOW              => __( 'The agent may look at this, but not change it. You can allow changes in Agent → Permissions.', 'zorem-ai-agent-connector' ),
			Decision::DESTRUCTIVE_DISABLED       => __( 'Deleting is switched off for this agent. You can allow it in Agent → Access & safety.', 'zorem-ai-agent-connector' ),
			Decision::AGENT_EXPIRED              => __( 'The agent’s end date has passed. You can change it in Agent → Access & safety.', 'zorem-ai-agent-connector' ),
			Decision::AGENT_REVOKED              => __( 'The agent is switched off.', 'zorem-ai-agent-connector' ),
			Decision::AGENT_SUSPENDED            => __( 'The agent is switched off.', 'zorem-ai-agent-connector' ),
			Decision::WP_DENIED                  => __( 'WordPress didn’t allow this.', 'zorem-ai-agent-connector' ),
			Decision::CAP_WITHHELD               => __( 'Agents are never allowed to do this. Do it yourself in WordPress.', 'zorem-ai-agent-connector' ),
			Decision::RATE_LIMITED               => __( 'The app sent too many requests in a short time. It can try again in a minute.', 'zorem-ai-agent-connector' ),
			Decision::HIDDEN_ABILITY             => __( 'No agent may use this tool.', 'zorem-ai-agent-connector' ),
			Decision::WRONG_ADDRESS              => __( 'The app used an old address. Copy the new one from the agent’s Connect page.', 'zorem-ai-agent-connector' ),
			Decision::UNGOVERNED                 => __( 'Agents OS can’t check this tool, so the agent may not use it. The Status tab names the cause.', 'zorem-ai-agent-connector' ),
			Decision::NO_CREDENTIALS             => __( 'The app didn’t send a token or a sign-in.', 'zorem-ai-agent-connector' ),
			Decision::INVALID_TOKEN              => __( 'The app used a token that is wrong or no longer works. Connect the app again.', 'zorem-ai-agent-connector' ),
			Decision::TOKEN_EXPIRED              => __( 'The sign-in had expired. Most apps renew it on their own; if not, connect the app again.', 'zorem-ai-agent-connector' ),
			Decision::TOKEN_ADDRESS_MISMATCH     => __( 'The agent’s address changed after the app connected. Connect the app again.', 'zorem-ai-agent-connector' ),
			Decision::OAUTH_REGISTRATION_OFF     => __( 'An app tried to sign in, but “Let Grok sign in” is off in Settings.', 'zorem-ai-agent-connector' ),
			Decision::OAUTH_REGISTRATION_HOST    => __( 'An app that isn’t allowed here tried to sign in.', 'zorem-ai-agent-connector' ),
			Decision::OAUTH_REGISTRATION_INVALID => $sign_in,
			Decision::OAUTH_UNKNOWN_CLIENT       => $sign_in,
			Decision::OAUTH_INVALID_REQUEST      => $sign_in,
			'request_failed'                     => __( 'The app’s request could not be read, so the tool did not run. Connect the app again if this keeps happening.', 'zorem-ai-agent-connector' ),
			'jsonrpc_batch'                      => __( 'The app sent several requests in one. This site takes them one at a time.', 'zorem-ai-agent-connector' ),
			'ai_agent_os_comments_closed'        => __( 'Comments are closed on this item.', 'zorem-ai-agent-connector' ),
			'ai_agent_os_trash_disabled'         => __( 'The trash is switched off on this site, so nothing was deleted.', 'zorem-ai-agent-connector' ),
			'ai_agent_os_protected_meta'         => __( 'This custom field is protected.', 'zorem-ai-agent-connector' ),
			'ai_agent_os_download_failed'        => __( 'The image could not be downloaded.', 'zorem-ai-agent-connector' ),
			'ai_agent_os_too_large'              => __( 'The file is too large.', 'zorem-ai-agent-connector' ),
		);

		if ( isset( $known[ $reason ] ) ) {
			return $known[ $reason ];
		}

		if ( ActivityRecorder::OUTCOME_REFUSED === $outcome ) {
			return __( 'The agent is not allowed to do this with this item.', 'zorem-ai-agent-connector' );
		}

		if ( false !== strpos( $reason, 'not_found' ) ) {
			return __( 'The item was not found.', 'zorem-ai-agent-connector' );
		}

		if ( 1 === preg_match( '/invalid|missing|empty|required|unsupported|unknown/', $reason ) ) {
			return __( 'The app’s request had a mistake in it, so nothing was changed.', 'zorem-ai-agent-connector' );
		}

		return __( 'The tool reported an error.', 'zorem-ai-agent-connector' );
	}
}

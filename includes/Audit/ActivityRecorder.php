<?php
/**
 * Writes the Activity Log.
 *
 * @package AiAgentOs
 */

declare( strict_types=1 );

namespace AiAgentOs\Audit;

use AiAgentOs\Agents\Agent;
use AiAgentOs\Auth\AgentContext;
use AiAgentOs\Core\Installer;
use AiAgentOs\Core\Settings;
use AiAgentOs\Governance\Decision;
use AiAgentOs\Governance\RiskClassifier;

defined( 'ABSPATH' ) || exit;

/**
 * Writes one row for each call the agent makes and each one it is refused.
 *
 * The permission gate and the MCP transport report everything here. What is
 * kept is deliberately little: when, which agent and app, which tool, what
 * came of it, and the number of the item it worked on. **Never the request,
 * the reply, or any text from either**: they can hold a customer's name,
 * email, phone number or address, a password or a token. An item's title is
 * looked up when the screen is opened, not stored.
 *
 * Rows go into the same table, with the same columns, as Agents OS PRO's log,
 * so they carry over on an upgrade. SOURCE marks the ones written here: this
 * plugin shows, clears and expires only those, and leaves a history PRO wrote
 * alone.
 */
final class ActivityRecorder {

	public const STATUS_SUCCESS = 'success';
	public const STATUS_ERROR   = 'error';

	/** What kind of call is being reported. */
	public const KIND_READ   = 'read';
	public const KIND_CHANGE = 'change';

	/** What came of a call, as the outcome column holds it (the same words as PRO's). */
	public const OUTCOME_DONE    = 'allowed';
	public const OUTCOME_REFUSED = 'denied';
	public const OUTCOME_FAILED  = 'error';

	/** Who wrote the row. */
	public const SOURCE = 'zorem-ai-agent-connector';

	/** The setting that turns the log on or off. */
	public const SETTING = 'activity_log_enabled';

	/**
	 * Largest item number kept. Anything longer is not an id this site handed
	 * out, and could be a phone number an app put in the wrong field.
	 */
	private const MAX_ID = 999999999;

	/**
	 * Most rows a minute for refusals with no agent behind them.
	 */
	private const ANONYMOUS_PER_MINUTE = 30;

	/**
	 * Input keys that name one item => what it is ('' to go by the tool's name).
	 */
	private const ID_KEYS = array(
		'order_id'   => 'order',
		'product_id' => 'product',
		'comment_id' => 'comment',
		'term_id'    => 'term',
		'item_id'    => 'menu_item',
		'menu_id'    => 'menu',
		'post_id'    => 'post',
		'page_id'    => 'post',
		'id'         => '',
	);

	/**
	 * A word in a tool's name => what its `id` is. The first match wins.
	 */
	private const WORDS = array(
		'comment'  => 'comment',
		'menu'     => 'menu',
		'term'     => 'term',
		'category' => 'term',
		'tag'      => 'term',
		'order'    => 'order',
		'customer' => 'customer',
		'user'     => 'user',
		'coupon'   => 'post',
		'product'  => 'product',
		'media'    => 'post',
		'image'    => 'post',
		'page'     => 'post',
		'post'     => 'post',
		'cpt'      => 'post',
	);

	/**
	 * Plugin settings.
	 *
	 * @var Settings
	 */
	private Settings $settings;

	/**
	 * Refusals already written in this request: one call is often checked more than once.
	 *
	 * @var array<string, true>
	 */
	private array $refused = array();

	/**
	 * How many reports this request has made, written or not.
	 *
	 * @var int
	 */
	private int $reports = 0;

	/**
	 * Constructor.
	 *
	 * @param Settings $settings Plugin settings.
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * A refusal.
	 *
	 * @param Agent|null           $agent        The agent, or null for the acting one.
	 * @param string               $ability_name Ability refused, '' for the connection itself.
	 * @param string               $reason       Reason slug.
	 * @param mixed                $input        The input. Only an item's number is taken from it.
	 * @param array<string, mixed> $context      Extra context; `risk` is kept.
	 */
	public function blocked( ?Agent $agent, string $ability_name, string $reason, $input = null, array $context = array() ): void {
		++$this->reports;

		/*
		 * Every app's first request carries no sign-in: that is how it learns
		 * that it needs one. Written down, each new connection, and every
		 * passing bot, would look like a refusal. Status still shows the last one.
		 */
		if ( Decision::NO_CREDENTIALS === $reason ) {
			return;
		}

		$row = $this->row( $agent, $ability_name, self::OUTCOME_REFUSED, $reason, $input, null, 0, $context );
		$key = AgentContext::request_id() . '|' . $ability_name . '|' . $row['object_id'];

		if ( isset( $this->refused[ $key ] ) ) {
			return;
		}

		$this->refused[ $key ] = true;

		if ( 0 === $row['agent_id'] && ! self::anonymous_row_allowed( $reason ) ) {
			return;
		}

		$this->insert( $row );
	}

	/**
	 * Whether a refusal with no agent behind it may write a row.
	 *
	 * Anyone can send a bad token, or a batch, as fast as they like. Checked
	 * here, where every refusal is written, so no caller can miss it. One row per IP
	 * address and reason per minute, and at most ANONYMOUS_PER_MINUTE rows a
	 * minute for the site however many IP addresses there are, keeps the log
	 * about the agent rather than about whoever is knocking. Per reason, so a
	 * burst of one kind of refusal cannot hide another.
	 *
	 * @param string $reason Block reason code.
	 */
	private static function anonymous_row_allowed( string $reason ): bool {
		$minute  = (int) floor( time() / MINUTE_IN_SECONDS );
		$address = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['REMOTE_ADDR'] ) ) : '';
		$mine    = 'aaos_anon_' . md5( $address . '|' . $reason . '|' . $minute );
		$site    = 'aaos_anon_site_' . $minute;
		$count   = (int) get_transient( $site );

		if ( false !== get_transient( $mine ) || $count >= self::ANONYMOUS_PER_MINUTE ) {
			return false;
		}

		set_transient( $mine, 1, 2 * MINUTE_IN_SECONDS );
		set_transient( $site, $count + 1, 2 * MINUTE_IN_SECONDS );

		return true;
	}

	/**
	 * A completed call.
	 *
	 * @param Agent|null           $agent        The agent, or null for the acting one.
	 * @param string               $ability_name Ability executed.
	 * @param string               $status       STATUS_SUCCESS or STATUS_ERROR.
	 * @param mixed                $input        The input. Only an item's number is taken from it.
	 * @param int|null             $duration_ms  How long it took.
	 * @param array<string, mixed> $context      Extra context; `risk` is kept, and `output` is read for a new item's number.
	 */
	public function executed( ?Agent $agent, string $ability_name, string $status, $input = null, ?int $duration_ms = null, array $context = array() ): void {
		++$this->reports;

		$output  = $context['output'] ?? null;
		$outcome = self::STATUS_ERROR === $status ? self::OUTCOME_FAILED : self::OUTCOME_DONE;
		$reason  = '';

		if ( self::OUTCOME_FAILED === $outcome ) {
			$reason = $output instanceof \WP_Error ? (string) $output->get_error_code() : (string) ( $context['error_code'] ?? 'ability_error' );

			// The tool itself said no (a protected item, another tool switched off): a refusal, not a fault.
			if ( $output instanceof \WP_Error ) {
				$data    = $output->get_error_data();
				$outcome = is_array( $data ) && in_array( (int) ( $data['status'] ?? 0 ), array( 401, 403 ), true ) ? self::OUTCOME_REFUSED : $outcome;
			}
		}

		$this->insert( $this->row( $agent, $ability_name, $outcome, $reason, $input, $output, (int) $duration_ms, $context ) );
	}

	/**
	 * How many reports this request has made so far, written or not.
	 */
	public function reports(): int {
		return $this->reports;
	}

	/**
	 * One row. Everything a caller could have put text in is reduced to a slug or a number.
	 *
	 * @param Agent|null           $agent        The agent, or null for the acting one.
	 * @param string               $ability_name Ability.
	 * @param string               $outcome      One of the OUTCOME_* constants.
	 * @param string               $reason       Reason slug.
	 * @param mixed                $input        The call's input.
	 * @param mixed                $output       The call's result.
	 * @param int                  $duration_ms  Milliseconds.
	 * @param array<string, mixed> $context      Extra context.
	 * @return array<string, mixed>
	 */
	private function row( ?Agent $agent, string $ability_name, string $outcome, string $reason, $input, $output, int $duration_ms, array $context ): array {
		$agent = $agent instanceof Agent ? $agent : AgentContext::get();
		$risk  = (string) ( $context['risk'] ?? '' );
		$risk  = in_array( $risk, array( RiskClassifier::RISK_READ, RiskClassifier::RISK_WRITE, RiskClassifier::RISK_DESTRUCTIVE ), true ) ? $risk : '';

		list( $object_type, $object_id ) = self::item( $ability_name, $input, $output );

		$channel = AgentContext::channel();

		return array(
			'created_at'    => current_time( 'mysql', true ),
			'agent_id'      => $agent instanceof Agent ? $agent->get_id() : 0,
			'agent_ref'     => $agent instanceof Agent ? $agent->ref() : '',
			'actor_type'    => $agent instanceof Agent ? 'agent' : 'system',
			'source_plugin' => self::SOURCE,
			'channel'       => '' !== $channel ? $channel : 'abilities',
			'action'        => self::tool_name( $ability_name ),
			'object_type'   => $object_type,
			'object_id'     => $object_id,
			'outcome'       => $outcome,
			'reason'        => substr( sanitize_key( $reason ), 0, 64 ),
			'request_id'    => AgentContext::request_id(),
			'duration_ms'   => max( 0, $duration_ms ),
			'context'       => '' === $risk ? null : (string) wp_json_encode( array( 'risk' => $risk ) ),
			'kind'          => '' === $risk ? '' : ( RiskClassifier::RISK_READ === $risk ? self::KIND_READ : self::KIND_CHANGE ),
			'client'        => CallingApp::name(),
		);
	}

	/**
	 * A tool name fit to keep: `unknown-tool` for text no tool could be called.
	 *
	 * An app may ask for any name at all, so a name that is not shaped like one is not kept.
	 *
	 * @param string $name Name as the call gave it.
	 */
	private static function tool_name( string $name ): string {
		// The connection itself was refused, before any tool was named.
		if ( '' === $name ) {
			return '';
		}

		return 1 === preg_match( '/^[a-z][a-z0-9_\-\/]{0,127}$/i', $name ) && 1 !== preg_match( '/\d{6,}/', $name ) ? $name : 'unknown-tool';
	}

	/**
	 * The one item a call worked on: what it is, and its number.
	 *
	 * @param string $ability_name Ability.
	 * @param mixed  $input        The call's input.
	 * @param mixed  $output       The call's result, read only for the number of something just made.
	 * @return array{0: string, 1: string} Type and id, both '' when the call was about no single item.
	 */
	private static function item( string $ability_name, $input, $output ): array {
		$type = self::type_by_name( $ability_name );

		foreach ( self::ID_KEYS as $key => $named ) {
			$id   = self::id_in( $input, $key );
			$what = '' !== $named ? $named : $type;

			if ( $id > 0 && '' !== $what ) {
				return array( $what, (string) $id );
			}
		}

		if ( '' === $type || $output instanceof \WP_Error || 1 !== preg_match( '/(create|duplicate|upload|add|reply)/', $ability_name ) ) {
			return array( '', '' );
		}

		$id = self::id_in( $output, 'id' );

		foreach ( array( 'item', 'post', 'page', 'order', 'product', 'comment', 'term', 'media', 'menu', 'coupon' ) as $key ) {
			if ( $id > 0 ) {
				break;
			}

			$id = self::id_in( is_array( $output ) ? ( $output[ $key ] ?? null ) : null, 'id' );
		}

		return $id > 0 ? array( $type, (string) $id ) : array( '', '' );
	}

	/**
	 * What a tool's `id` is, going by the words in its name.
	 *
	 * @param string $ability_name Ability, e.g. "woocommerce/order-update-status".
	 */
	private static function type_by_name( string $ability_name ): string {
		$slash = strrpos( $ability_name, '/' );
		$words = preg_split( '/[^a-z]+/', strtolower( false === $slash ? $ability_name : substr( $ability_name, $slash + 1 ) ) );
		$words = is_array( $words ) ? $words : array();

		// "Assign terms to a post": the number is the post's.
		if ( in_array( 'assign', $words, true ) ) {
			return 'post';
		}

		foreach ( self::WORDS as $word => $type ) {
			if ( in_array( $word, $words, true ) || in_array( $word . 's', $words, true ) ) {
				return $type;
			}
		}

		return '';
	}

	/**
	 * An item number under a key, 0 when there is none.
	 *
	 * @param mixed  $value Array or object.
	 * @param string $key   Key.
	 */
	private static function id_in( $value, string $key ): int {
		$value = is_object( $value ) ? get_object_vars( $value ) : $value;
		$id    = is_array( $value ) ? ( $value[ $key ] ?? 0 ) : 0;

		if ( ! is_int( $id ) && ! ( is_string( $id ) && ctype_digit( $id ) ) ) {
			return 0;
		}

		// By length first: a very long number does not fit an integer.
		return strlen( (string) $id ) <= strlen( (string) self::MAX_ID ) && (int) $id > 0 ? (int) $id : 0;
	}

	/**
	 * Write one row, when the log is on.
	 *
	 * A table that cannot be written never fails the agent's call; Status names a missing table.
	 *
	 * @param array<string, mixed> $row Column values.
	 */
	private function insert( array $row ): void {
		global $wpdb;

		if ( ! $this->settings->bool( self::SETTING ) ) {
			return;
		}

		$formats = array();

		foreach ( array_keys( $row ) as $column ) {
			// Explicit formats: WordPress maps a column named object_id to %d globally.
			$formats[] = in_array( $column, array( 'agent_id', 'duration_ms' ), true ) ? '%d' : '%s';
		}

		$suppressed = $wpdb->suppress_errors( true );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- This plugin's own table.
		$wpdb->insert( Installer::table( Installer::TABLE_AUDIT ), $row, $formats );
		$wpdb->suppress_errors( $suppressed );
	}
}

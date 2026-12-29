<?php
/**
 * REST: the Knowledgebase screen.
 *
 * @package ZoremAgentBrain
 */

declare( strict_types=1 );

namespace ZoremAgentBrain\V1\Rest;

use ZoremAgentBrain\V1\Brain;
use ZoremAgentBrain\V1\Knowledgebase\Categories;
use ZoremAgentBrain\V1\Knowledgebase\Entries;
use ZoremAgentBrain\V1\Knowledgebase\PostType;

defined( 'ABSPATH' ) || exit;

/**
 * `/knowledgebase` routes. Administrators only, reading included.
 *
 * Every change answers with the whole list again, so the screen always shows
 * what is stored. Agents have no route here: they read through the Brain's
 * knowledge abilities.
 */
final class KnowledgebaseController extends Controller {

	/**
	 * Register the routes.
	 */
	public function register_routes(): void {
		$id    = '/(?P<id>\d+)';
		$entry = array(
			'title'    => array(
				'type'     => 'string',
				'required' => true,
			),
			'content'  => array(
				'type'     => 'string',
				'required' => true,
			),
			'category' => array(
				'type'     => 'integer',
				'required' => true,
			),
			'status'   => array(
				'type'     => 'string',
				'enum'     => PostType::STATUSES,
				'required' => true,
			),
			'note'     => array(
				'type'      => 'string',
				'default'   => '',
				'maxLength' => Entries::MAX_NOTE,
			),
		);

		$this->route( '/knowledgebase', \WP_REST_Server::READABLE, array( $this, 'show' ) );
		$this->route(
			'/knowledgebase/search',
			\WP_REST_Server::READABLE,
			array( $this, 'search' ),
			array(
				// Not sanitised as a text field: that turns "<" into an entity, and the words would no longer match the text.
				'words' => array(
					'type'      => 'string',
					'required'  => true,
					'minLength' => 1,
					'maxLength' => 200,
				),
			)
		);
		$this->route( '/knowledgebase/entries', \WP_REST_Server::CREATABLE, array( $this, 'save' ), $entry );
		$this->route( '/knowledgebase/entries' . $id, \WP_REST_Server::READABLE, array( $this, 'entry' ) );
		$this->route( '/knowledgebase/entries' . $id, 'PUT', array( $this, 'save' ), $entry + array( 'stamp' => self::required_string( 32 ) ) );
		$this->route( '/knowledgebase/entries' . $id, \WP_REST_Server::DELETABLE, array( $this, 'delete' ) );
		$this->route( '/knowledgebase/entries' . $id . '/status', 'PUT', array( $this, 'status' ), array( 'status' => $entry['status'] ) );
		$this->route(
			'/knowledgebase/order',
			'PUT',
			array( $this, 'order' ),
			array(
				'ids' => array(
					'type'     => 'array',
					'items'    => array( 'type' => 'integer' ),
					'maxItems' => Entries::LIMIT,
					'required' => true,
				),
			)
		);
		$this->route( '/knowledgebase/categories', \WP_REST_Server::CREATABLE, array( $this, 'add_category' ), array( 'name' => self::required_string( Categories::MAX_NAME ) ) );
		$this->route( '/knowledgebase/categories' . $id, 'PUT', array( $this, 'rename_category' ), array( 'name' => self::required_string( Categories::MAX_NAME ) ) );
		$this->route( '/knowledgebase/categories' . $id, \WP_REST_Server::DELETABLE, array( $this, 'delete_category' ) );
	}

	/**
	 * Reading needs an administrator too: drafts are listed here.
	 *
	 * @return true|\WP_Error
	 */
	public function check_permission() {
		$allowed = parent::check_permission();

		if ( true !== $allowed || current_user_can( 'manage_options' ) ) {
			return $allowed;
		}

		return new \WP_Error( 'zorem_agent_brain_forbidden', __( 'Only a site administrator can open the Knowledgebase.', 'zorem-ai-agent-connector' ), array( 'status' => 403 ) );
	}

	/**
	 * What the screen shows.
	 *
	 * @return array{entries: array<int, array<string, mixed>>, cut: bool, categories: array<int, array<string, mixed>>}
	 */
	public static function state(): array {
		$entries = Brain::get( Entries::class )->all();

		$state = array(
			'entries'    => $entries['items'],
			'cut'        => $entries['cut'],
			'categories' => Brain::get( Categories::class )->all(),
		);

		/**
		 * Filters what the Knowledgebase screen gets, so a host can add its own part.
		 *
		 * @param array<string, mixed> $state The screen's data.
		 */
		return (array) apply_filters( 'zorem_agent_brain_kb_state', $state );
	}

	/**
	 * The screen's data.
	 *
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function show() {
		return $this->respond( self::state() );
	}

	/**
	 * The entries that hold the words.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function search( \WP_REST_Request $request ) {
		return $this->respond( array( 'ids' => Brain::get( Entries::class )->search( (string) $request['words'] ) ) );
	}

	/**
	 * One entry with its text.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function entry( \WP_REST_Request $request ) {
		$entry = Brain::get( Entries::class )->get( (int) $request['id'] );

		return $this->respond( null === $entry ? new \WP_Error( 'zorem_agent_brain_kb_missing', __( 'That entry no longer exists.', 'zorem-ai-agent-connector' ), array( 'status' => 404 ) ) : $entry );
	}

	/**
	 * Create or change an entry.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function save( \WP_REST_Request $request ) {
		$data = array();

		foreach ( array( 'title', 'content', 'category', 'status', 'note', 'stamp' ) as $field ) {
			$data[ $field ] = $request[ $field ];
		}

		return $this->with_state( Brain::get( Entries::class )->save( (int) $request['id'], $data ) );
	}

	/**
	 * Delete an entry.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function delete( \WP_REST_Request $request ) {
		return $this->with_state( Brain::get( Entries::class )->delete( (int) $request['id'] ) );
	}

	/**
	 * Publish an entry or switch it to draft.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function status( \WP_REST_Request $request ) {
		return $this->with_state( Brain::get( Entries::class )->set_status( (int) $request['id'], (string) $request['status'] ) );
	}

	/**
	 * Save the order.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function order( \WP_REST_Request $request ) {
		return $this->with_state( Brain::get( Entries::class )->reorder( (array) $request['ids'] ) );
	}

	/**
	 * Add a category.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function add_category( \WP_REST_Request $request ) {
		return $this->with_state( Brain::get( Categories::class )->add( (string) $request['name'] ) );
	}

	/**
	 * Rename a category. Its entries' copies carry the name, so they follow.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function rename_category( \WP_REST_Request $request ) {
		$renamed = Brain::get( Categories::class )->rename( (int) $request['id'], (string) $request['name'] );

		if ( true === $renamed ) {
			Brain::get( Entries::class )->sync_all( (int) $request['id'] );
			Entries::changed( 0 );
		}

		return $this->with_state( $renamed );
	}

	/**
	 * Delete an empty category.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function delete_category( \WP_REST_Request $request ) {
		return $this->with_state( Brain::get( Categories::class )->delete( (int) $request['id'] ) );
	}

	/**
	 * A change's result with the screen's data, or its error.
	 *
	 * @param array<string, mixed>|true|\WP_Error $result What the change returned.
	 * @return \WP_REST_Response|\WP_Error
	 */
	private function with_state( $result ) {
		return $this->respond(
			is_wp_error( $result ) ? $result : array(
				'result' => is_array( $result ) ? $result : array(),
				'state'  => self::state(),
			)
		);
	}
}

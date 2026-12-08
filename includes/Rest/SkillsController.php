<?php
/**
 * Skill endpoints.
 *
 * @package AiAgentOs
 */

declare( strict_types=1 );

namespace AiAgentOs\Rest;

defined( 'ABSPATH' ) || exit;

use AiAgentOs\Agents\Agent;
use AiAgentOs\Agents\AgentRepository;
use AiAgentOs\Skills\Skill;
use AiAgentOs\Skills\SkillRepository;
use AiAgentOs\Skills\SkillResolver;

/**
 * Write, change and delete skills, and choose an agent's skills.
 *
 * Writing a skill needs a site administrator (`check_site_permission`), not
 * only `manage_agent_os`, which can be handed to a Shop Manager: a skill's
 * text goes into the instructions of every agent that has it, including
 * agents acting for the administrator. Choosing which existing skills an
 * agent has changes no permission, so `manage_agent_os` is enough for that.
 */
final class SkillsController extends AbstractAdminController {

	/**
	 * Register routes.
	 */
	public function register_routes(): void {
		$fields = array(
			'title'       => array(
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
			),
			'description' => array(
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
			),
			'content'     => array(
				'type' => 'string',
			),
			'abilities'   => array(
				'type'  => 'array',
				'items' => array( 'type' => 'string' ),
			),
		);

		register_rest_route(
			$this->namespace(),
			'/skills',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( $this, 'list_skills' ),
					'permission_callback' => array( $this, 'check_permission' ),
				),
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_skill' ),
					'permission_callback' => array( $this, 'check_site_permission' ),
					'args'                => $fields,
				),
			)
		);

		register_rest_route(
			$this->namespace(),
			'/skills/(?P<id>\d+)',
			array(
				array(
					'methods'             => \WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_skill' ),
					'permission_callback' => array( $this, 'check_site_permission' ),
					'args'                => $fields,
				),
				array(
					'methods'             => \WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_skill' ),
					'permission_callback' => array( $this, 'check_site_permission' ),
				),
			)
		);

		register_rest_route(
			$this->namespace(),
			'/agent/skills',
			array(
				'methods'             => \WP_REST_Server::EDITABLE,
				'callback'            => array( $this, 'assign_skills' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'args'                => array(
					'skill_ids' => array(
						'type'     => 'array',
						'items'    => array( 'type' => 'integer' ),
						'required' => true,
					),
				),
			)
		);
	}

	/**
	 * Every skill, with the agents that have it.
	 */
	public function list_skills(): \WP_REST_Response {
		$skills = $this->repository();
		$items  = array();

		foreach ( $skills->all() as $skill ) {
			$items[] = $this->describe( $skill );
		}

		return rest_ensure_response(
			array(
				'items'   => $items,
				'count'   => count( $items ),
				'limit'   => $skills->limit(),
				'can_add' => $skills->can_add(),
				'kept'    => $skills->kept(),
			)
		);
	}

	/**
	 * Write a skill.
	 *
	 * @param \WP_REST_Request $request The request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function create_skill( \WP_REST_Request $request ) {
		$skill = $this->repository()->create( $this->fields( $request ) );

		if ( is_wp_error( $skill ) ) {
			return $skill;
		}

		$response = rest_ensure_response( $this->describe( $skill ) );
		$response->set_status( 201 );

		return $response;
	}

	/**
	 * Change a skill.
	 *
	 * @param \WP_REST_Request $request The request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function update_skill( \WP_REST_Request $request ) {
		$skill = $this->repository()->update( (int) $request->get_param( 'id' ), $this->fields( $request ) );

		if ( is_wp_error( $skill ) ) {
			return $skill;
		}

		return rest_ensure_response( $this->describe( $skill ) );
	}

	/**
	 * Delete a skill.
	 *
	 * @param \WP_REST_Request $request The request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function delete_skill( \WP_REST_Request $request ) {
		$deleted = $this->repository()->delete( (int) $request->get_param( 'id' ) );

		if ( is_wp_error( $deleted ) ) {
			return $deleted;
		}

		return rest_ensure_response( array( 'deleted' => true ) );
	}

	/**
	 * Set which skills the site's agent has.
	 *
	 * @param \WP_REST_Request $request The request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function assign_skills( \WP_REST_Request $request ) {
		/**
		 * Agent repository.
		 *
		 * @var AgentRepository $agents
		 */
		$agents = $this->service( AgentRepository::class );
		$agent  = $agents->get();

		if ( ! $agent instanceof Agent ) {
			return $this->error( 'ai_agent_os_agent_not_found', __( 'Agent not found.', 'zorem-ai-agent-connector' ), 404 );
		}

		$skills   = $this->repository();
		$assigned = $skills->assign( $agent, array_map( 'intval', (array) $request->get_param( 'skill_ids' ) ) );

		if ( is_wp_error( $assigned ) ) {
			return $assigned;
		}

		$agents->flush_cache();
		$agent = $agents->get();

		if ( ! $agent instanceof Agent ) {
			return $this->error( 'ai_agent_os_agent_not_found', __( 'Agent not found.', 'zorem-ai-agent-connector' ), 404 );
		}

		/**
		 * Which skills reach an agent.
		 *
		 * @var SkillResolver $resolver
		 */
		$resolver = $this->service( SkillResolver::class );
		$items    = array();

		foreach ( $skills->assigned( $agent ) as $skill ) {
			$items[] = array(
				'id'        => $skill->get_id(),
				'title'     => $skill->get_title(),
				'held_back' => $resolver->held_back( $agent, $skill ),
			);
		}

		return rest_ensure_response(
			array(
				'agent_id' => $agent->get_id(),
				'skills'   => $items,
			)
		);
	}

	/**
	 * A skill as the screens see it.
	 *
	 * @param Skill $skill The skill.
	 * @return array<string, mixed>
	 */
	private function describe( Skill $skill ): array {
		$agents = array();

		foreach ( $this->repository()->agents_with( $skill->get_id() ) as $agent ) {
			$agents[] = array(
				'id'   => $agent->get_id(),
				'name' => $agent->get_name(),
			);
		}

		return array_merge(
			$skill->to_array(),
			array(
				'uri'    => SkillResolver::resource_uri( $skill->get_id() ),
				'agents' => $agents,
			)
		);
	}

	/**
	 * The skill fields a request carries.
	 *
	 * Only the fields sent, so a change to one field leaves the others as they were.
	 *
	 * @param \WP_REST_Request $request The request.
	 * @return array<string, mixed>
	 */
	private function fields( \WP_REST_Request $request ): array {
		$fields = array();

		foreach ( array( 'title', 'description', 'content', 'abilities' ) as $key ) {
			if ( $request->has_param( $key ) ) {
				$fields[ $key ] = $request->get_param( $key );
			}
		}

		return $fields;
	}

	/**
	 * Skill storage.
	 */
	private function repository(): SkillRepository {
		return $this->service( SkillRepository::class );
	}
}

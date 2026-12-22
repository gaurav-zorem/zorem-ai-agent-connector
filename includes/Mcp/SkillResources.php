<?php
/**
 * Skills as MCP resources.
 *
 * @package AiAgentOs
 */

declare( strict_types=1 );

namespace AiAgentOs\Mcp;

defined( 'ABSPATH' ) || exit;

use AiAgentOs\Agents\Agent;
use AiAgentOs\Auth\AgentContext;
use AiAgentOs\Skills\Skill;
use AiAgentOs\Skills\SkillRepository;
use AiAgentOs\Skills\SkillResolver;

/**
 * Lets an agent's MCP client read the full text of its skills.
 *
 * The server's instructions carry each skill cut short (see `SkillResolver`);
 * this carries the whole of it. The MCP Adapter projects abilities into
 * resources, so each skill is registered as an ability
 * (`ai-agent-os/skill-<id>`). An agent's server lists only the skills sent to
 * it, and reading one asks the resolver again for the acting agent: the list
 * is a convenience, the read is the boundary — the same rule as the Website
 * Brain's resources.
 *
 * A skill is written by an administrator of this site, so its text is served
 * as written, not fenced as untrusted.
 */
final class SkillResources {

	/** Ability name prefix. `PermissionResolver` recognises skills by it. */
	public const PREFIX = 'ai-agent-os/skill-';

	/**
	 * Skill storage.
	 *
	 * @var SkillRepository
	 */
	private SkillRepository $skills;

	/**
	 * Which skills reach an agent.
	 *
	 * @var SkillResolver
	 */
	private SkillResolver $resolver;

	/**
	 * Constructor.
	 *
	 * @param SkillRepository $skills   Skill storage.
	 * @param SkillResolver   $resolver Which skills reach an agent.
	 */
	public function __construct( SkillRepository $skills, SkillResolver $resolver ) {
		$this->skills   = $skills;
		$this->resolver = $resolver;
	}

	/**
	 * Hook registration.
	 */
	public function register(): void {
		// After the Brain's entries (100), so skills come after them in the resource list.
		add_action( 'wp_abilities_api_init', array( $this, 'register_skills' ), 101 );
	}

	/**
	 * Register every skill as a resource ability.
	 */
	public function register_skills(): void {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return;
		}

		foreach ( $this->skills->all() as $skill ) {
			$this->register_skill( $skill );
		}
	}

	/**
	 * The resource ability names an agent's server lists.
	 *
	 * @param Agent $agent The agent.
	 * @return array<int, string>
	 */
	public function resources_for( Agent $agent ): array {
		$names = array();

		foreach ( $this->resolver->served( $agent ) as $skill ) {
			$name = self::ability_name( $skill->get_id() );

			if ( function_exists( 'wp_has_ability' ) && wp_has_ability( $name ) ) {
				$names[] = $name;
			}
		}

		return $names;
	}

	/**
	 * The ability name for a skill.
	 *
	 * @param int $skill_id Skill id.
	 */
	public static function ability_name( int $skill_id ): string {
		return self::PREFIX . $skill_id;
	}

	/**
	 * The skill id an ability name carries, or 0.
	 *
	 * @param string $name Ability name.
	 */
	public static function skill_id( string $name ): int {
		if ( 0 !== strpos( $name, self::PREFIX ) ) {
			return 0;
		}

		$id = substr( $name, strlen( self::PREFIX ) );

		return ctype_digit( $id ) ? (int) $id : 0;
	}

	/**
	 * Register one skill.
	 *
	 * @param Skill $skill The skill.
	 */
	private function register_skill( Skill $skill ): void {
		$name = self::ability_name( $skill->get_id() );

		if ( function_exists( 'wp_has_ability' ) && wp_has_ability( $name ) ) {
			return;
		}

		$id       = $skill->get_id();
		$uri      = SkillResolver::resource_uri( $id );
		$skills   = $this->skills;
		$resolver = $this->resolver;

		wp_register_ability(
			$name,
			array(
				'label'               => $skill->get_title(),
				'description'         => '' !== $skill->get_description() ? $skill->get_description() : $skill->get_title(),
				'category'            => BrainResources::CATEGORY,
				'input_schema'        => array(),
				'output_schema'       => array(),
				'permission_callback' => static fn(): bool => AgentContext::has(),
				'execute_callback'    => static function () use ( $id, $uri, $skills, $resolver ) {
					$agent = AgentContext::get();
					$skill = $skills->find( $id );

					// Asked again for the acting agent, and read fresh, not from what was registered.
					if ( ! $agent instanceof Agent || ! $skill instanceof Skill || ! $resolver->is_served( $agent, $id ) ) {
						return new \WP_Error( 'ai_agent_os_resource_not_readable', __( 'That skill is not available to this agent.', 'zorem-ai-agent-connector' ) );
					}

					return array(
						array(
							'uri'      => $uri,
							'mimeType' => 'text/markdown',
							'text'     => '# ' . $skill->get_title() . "\n\n" . $skill->get_content(),
						),
					);
				},
				'meta'                => array(
					'uri'         => $uri,
					'annotations' => array( 'readonly' => true ),
					'zorem'       => array(
						'risk'     => 'read',
						'skill_id' => $id,
					),
					// Adapter 0.5+ reads the URI from mcp.uri; the top-level key above is for older copies.
					'mcp'         => array(
						'type'     => 'resource',
						'uri'      => $uri,
						'mimeType' => 'text/markdown',
						'public'   => false,
					),
				),
			)
		);
	}
}

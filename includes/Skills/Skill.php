<?php
/**
 * One skill: instructions an administrator writes for agents.
 *
 * @package AiAgentOs
 */

declare( strict_types=1 );

namespace AiAgentOs\Skills;

defined( 'ABSPATH' ) || exit;

/**
 * A skill tells an agent how to work on this site: store rules, tone, the
 * steps to follow. It is written by an administrator and assigned to agents.
 *
 * A skill never grants anything. What an agent may do is decided by its
 * permissions alone; a skill only guides how it uses what it already has.
 * When a skill names tools, it reaches only agents that can use at least one
 * of them (see `SkillResolver`).
 */
final class Skill {

	/** Longest title, in characters. */
	public const MAX_TITLE = 100;

	/** Longest description, in characters. */
	public const MAX_DESCRIPTION = 200;

	/** Longest instructions, in characters. */
	public const MAX_CONTENT = 20000;

	/** How much of the instructions goes into the MCP server's instructions, in characters. */
	public const EXCERPT_LENGTH = 2000;

	/**
	 * Id.
	 *
	 * @var int
	 */
	private int $id;

	/**
	 * Title.
	 *
	 * @var string
	 */
	private string $title;

	/**
	 * One-line description.
	 *
	 * @var string
	 */
	private string $description;

	/**
	 * The instructions, in Markdown.
	 *
	 * @var string
	 */
	private string $content;

	/**
	 * Ability names the skill is about. Empty: any agent it is assigned to.
	 *
	 * @var array<int, string>
	 */
	private array $abilities;

	/**
	 * Created, UTC `Y-m-d H:i:s`.
	 *
	 * @var string
	 */
	private string $created_at;

	/**
	 * Last changed, UTC `Y-m-d H:i:s`.
	 *
	 * @var string
	 */
	private string $updated_at;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $data Stored skill.
	 */
	public function __construct( array $data ) {
		$this->id          = (int) ( $data['id'] ?? 0 );
		$this->title       = (string) ( $data['title'] ?? '' );
		$this->description = (string) ( $data['description'] ?? '' );
		$this->content     = (string) ( $data['content'] ?? '' );
		$this->abilities   = array_values( array_filter( array_map( 'strval', (array) ( $data['abilities'] ?? array() ) ) ) );
		$this->created_at  = (string) ( $data['created_at'] ?? '' );
		$this->updated_at  = (string) ( $data['updated_at'] ?? '' );
	}

	/**
	 * Id.
	 */
	public function get_id(): int {
		return $this->id;
	}

	/**
	 * Title.
	 */
	public function get_title(): string {
		return $this->title;
	}

	/**
	 * Description.
	 */
	public function get_description(): string {
		return $this->description;
	}

	/**
	 * The instructions.
	 */
	public function get_content(): string {
		return $this->content;
	}

	/**
	 * Ability names the skill is about.
	 *
	 * @return array<int, string>
	 */
	public function get_abilities(): array {
		return $this->abilities;
	}

	/**
	 * Created, UTC.
	 */
	public function get_created_at(): string {
		return $this->created_at;
	}

	/**
	 * Last changed, UTC.
	 */
	public function get_updated_at(): string {
		return $this->updated_at;
	}

	/**
	 * The start of the instructions, for the MCP server's instructions.
	 *
	 * Cut at a word boundary, with an ellipsis when anything was left out.
	 *
	 * @param int $length Most characters.
	 */
	public function excerpt( int $length = self::EXCERPT_LENGTH ): string {
		$content = trim( $this->content );

		if ( mb_strlen( $content ) <= $length ) {
			return $content;
		}

		$cut   = mb_substr( $content, 0, $length );
		$space = mb_strrpos( $cut, ' ' );

		if ( false !== $space && $space > (int) ( $length * 0.8 ) ) {
			$cut = mb_substr( $cut, 0, $space );
		}

		return rtrim( $cut ) . '…';
	}

	/**
	 * Whether the excerpt leaves part of the instructions out.
	 *
	 * @param int $length Most characters.
	 */
	public function is_truncated( int $length = self::EXCERPT_LENGTH ): bool {
		return mb_strlen( trim( $this->content ) ) > $length;
	}

	/**
	 * The stored shape.
	 *
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		return array(
			'id'          => $this->id,
			'title'       => $this->title,
			'description' => $this->description,
			'content'     => $this->content,
			'abilities'   => $this->abilities,
			'created_at'  => $this->created_at,
			'updated_at'  => $this->updated_at,
		);
	}
}

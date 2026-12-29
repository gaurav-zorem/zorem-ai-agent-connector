<?php
/**
 * Knowledgebase categories.
 *
 * @package ZoremAgentBrain
 */

declare( strict_types=1 );

namespace ZoremAgentBrain\V1\Knowledgebase;

defined( 'ABSPATH' ) || exit;

/**
 * The categories an administrator sorts entries into.
 *
 * One category always exists: a new site starts with "General", new entries go
 * there, and it can be renamed but not deleted. Any other category can be
 * deleted once it has no entries, so deleting one never moves anything.
 */
final class Categories {

	/** Option holding the id of the category that always stays. */
	public const OPTION_DEFAULT = 'zorem_agent_brain_kb_default_category';

	public const MAX_NAME = 40;
	public const MAX      = 50;

	/**
	 * Every category, the default first, then in the order they were added.
	 *
	 * @return array<int, array{id: int, name: string, fixed: bool}>
	 */
	public function all(): array {
		$default = $this->default_id();
		$rows    = array();

		foreach ( $this->terms() as $term ) {
			$row = array(
				'id'    => (int) $term->term_id,
				'name'  => self::name( $term ),
				'fixed' => (int) $term->term_id === $default,
			);

			if ( $row['fixed'] ) {
				array_unshift( $rows, $row );
			} else {
				$rows[] = $row;
			}
		}

		return $rows;
	}

	/**
	 * The category that always stays, created when there is none.
	 */
	public function default_id(): int {
		$id   = (int) get_option( self::OPTION_DEFAULT, 0 );
		$term = $id > 0 ? get_term( $id, PostType::TAXONOMY ) : null;

		if ( $term instanceof \WP_Term ) {
			return $id;
		}

		$terms = $this->terms();

		if ( array() !== $terms ) {
			$id = (int) $terms[0]->term_id;
		} else {
			$created = wp_insert_term( wp_slash( __( 'General', 'zorem-ai-agent-connector' ) ), PostType::TAXONOMY );

			// Two requests at once: the second is told which one the first made.
			$id = is_wp_error( $created ) ? (int) $created->get_error_data( 'term_exists' ) : (int) $created['term_id'];
		}

		if ( $id > 0 ) {
			update_option( self::OPTION_DEFAULT, $id, false );
		}

		return $id;
	}

	/**
	 * Whether a category exists.
	 *
	 * @param int $id Category id.
	 */
	public function exists( int $id ): bool {
		return $id > 0 && get_term( $id, PostType::TAXONOMY ) instanceof \WP_Term;
	}

	/**
	 * An entry's category, the default when it has none.
	 *
	 * @param int $post_id Entry id.
	 * @return array{id: int, name: string}
	 */
	public function of_entry( int $post_id ): array {
		$terms = get_the_terms( $post_id, PostType::TAXONOMY );
		$term  = is_array( $terms ) && array() !== $terms ? reset( $terms ) : get_term( $this->default_id(), PostType::TAXONOMY );

		return $term instanceof \WP_Term
			? array(
				'id'   => (int) $term->term_id,
				'name' => self::name( $term ),
			)
			: array(
				'id'   => 0,
				'name' => '',
			);
	}

	/**
	 * Add a category, or return the one that already has this name.
	 *
	 * @param string $name Name.
	 * @return array{id: int, existed: bool}|\WP_Error
	 */
	public function add( string $name ) {
		$name = self::clean( $name );

		if ( '' === $name ) {
			return self::nameless();
		}

		$same = $this->find( $name );

		if ( $same > 0 ) {
			return array(
				'id'      => $same,
				'existed' => true,
			);
		}

		if ( count( $this->terms() ) >= self::MAX ) {
			/* translators: %d: most categories allowed. */
			return new \WP_Error( 'zorem_agent_brain_kb_categories_full', sprintf( __( 'You can have up to %d categories.', 'zorem-ai-agent-connector' ), self::MAX ), array( 'status' => 400 ) );
		}

		// The first category ever added must not become the one that always stays.
		$this->default_id();

		$created = wp_insert_term( wp_slash( $name ), PostType::TAXONOMY );

		if ( is_wp_error( $created ) ) {
			return $created;
		}

		return array(
			'id'      => (int) $created['term_id'],
			'existed' => false,
		);
	}

	/**
	 * Rename a category.
	 *
	 * @param int    $id   Category id.
	 * @param string $name New name.
	 * @return true|\WP_Error
	 */
	public function rename( int $id, string $name ) {
		$name = self::clean( $name );

		if ( ! $this->exists( $id ) ) {
			return self::missing();
		}

		if ( '' === $name ) {
			return self::nameless();
		}

		$same = $this->find( $name );

		if ( $same > 0 && $same !== $id ) {
			return new \WP_Error( 'zorem_agent_brain_kb_category_exists', __( 'That category already exists.', 'zorem-ai-agent-connector' ), array( 'status' => 400 ) );
		}

		$updated = wp_update_term( $id, PostType::TAXONOMY, array( 'name' => wp_slash( $name ) ) );

		return is_wp_error( $updated ) ? $updated : true;
	}

	/**
	 * Delete an empty category.
	 *
	 * @param int $id Category id.
	 * @return true|\WP_Error
	 */
	public function delete( int $id ) {
		if ( ! $this->exists( $id ) ) {
			return self::missing();
		}

		if ( $id === $this->default_id() ) {
			return new \WP_Error( 'zorem_agent_brain_kb_category_fixed', __( 'This category always stays: new entries start there.', 'zorem-ai-agent-connector' ), array( 'status' => 400 ) );
		}

		if ( array() !== get_objects_in_term( $id, PostType::TAXONOMY ) ) {
			return new \WP_Error( 'zorem_agent_brain_kb_category_used', __( 'Move its entries to another category first.', 'zorem-ai-agent-connector' ), array( 'status' => 400 ) );
		}

		$deleted = wp_delete_term( $id, PostType::TAXONOMY );

		if ( is_wp_error( $deleted ) ) {
			return $deleted;
		}

		return true === $deleted ? true : self::missing();
	}

	/**
	 * Every category term, oldest first.
	 *
	 * @return array<int, \WP_Term>
	 */
	private function terms(): array {
		$terms = get_terms(
			array(
				'taxonomy'   => PostType::TAXONOMY,
				'hide_empty' => false,
				'orderby'    => 'term_id',
				'order'      => 'ASC',
			)
		);

		return is_array( $terms ) ? array_values( $terms ) : array();
	}

	/**
	 * The category with this name, whatever its capitals; 0 for none.
	 *
	 * @param string $name Name.
	 */
	private function find( string $name ): int {
		foreach ( $this->terms() as $term ) {
			if ( mb_strtolower( self::name( $term ) ) === mb_strtolower( $name ) ) {
				return (int) $term->term_id;
			}
		}

		return 0;
	}

	/**
	 * A term's name as it was typed. WordPress stores "&" as an entity.
	 *
	 * @param \WP_Term $term The term.
	 */
	private static function name( \WP_Term $term ): string {
		return html_entity_decode( $term->name, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}

	/**
	 * A name, tidied and bounded.
	 *
	 * @param string $name Name as typed.
	 */
	private static function clean( string $name ): string {
		return trim( mb_substr( sanitize_text_field( $name ), 0, self::MAX_NAME ) );
	}

	/**
	 * The error for an empty name.
	 */
	private static function nameless(): \WP_Error {
		return new \WP_Error( 'zorem_agent_brain_kb_category_name', __( 'Give the category a name.', 'zorem-ai-agent-connector' ), array( 'status' => 400 ) );
	}

	/**
	 * The error for a category that is gone.
	 */
	private static function missing(): \WP_Error {
		return new \WP_Error( 'zorem_agent_brain_kb_category_missing', __( 'That category no longer exists.', 'zorem-ai-agent-connector' ), array( 'status' => 404 ) );
	}
}

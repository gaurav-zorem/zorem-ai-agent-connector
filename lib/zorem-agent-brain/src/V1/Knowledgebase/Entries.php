<?php
/**
 * Knowledgebase entries.
 *
 * @package ZoremAgentBrain
 */

declare( strict_types=1 );

namespace ZoremAgentBrain\V1\Knowledgebase;

use ZoremAgentBrain\V1\Extraction\Provenance;
use ZoremAgentBrain\V1\Store\KnowledgeEntry;
use ZoremAgentBrain\V1\Store\KnowledgeRepository;

defined( 'ABSPATH' ) || exit;

/**
 * Writes entries, and keeps the Website Brain's copy of the published ones.
 *
 * An entry is a private post (see PostType). Agents never read the post: they
 * read the Brain's own store, through KnowledgeGate, and only a published
 * entry is put there. A draft is not hidden from agents, it is absent.
 *
 * Text is Markdown and is kept exactly as typed. It is stored with `&`, `<`
 * and `>` as entities, so WordPress's HTML filter has nothing to change
 * whoever saves it, and nothing that prints the post could run it.
 */
final class Entries {

	public const MAX_TITLE   = 150;
	public const MAX_CONTENT = 20000;
	public const MAX_NOTE    = 120;

	/** Most entries listed at once; the screen says when there are more. */
	public const LIMIT = 500;

	private const META_VERSION = '_zorem_kb_version';
	private const META_NOTE    = '_zorem_kb_note';
	private const META_EDITOR  = '_zorem_kb_editor';

	/** Where the last change came from when it was not typed here, such as "GitHub". */
	private const META_SOURCE = '_zorem_kb_source';

	/**
	 * The Brain's store.
	 *
	 * @var KnowledgeRepository
	 */
	private KnowledgeRepository $repository;

	/**
	 * Categories.
	 *
	 * @var Categories
	 */
	private Categories $categories;

	/**
	 * Whether this class is saving: the copy is made once, when the save is complete.
	 *
	 * @var bool
	 */
	private bool $saving = false;

	/**
	 * Constructor.
	 *
	 * @param KnowledgeRepository $repository The Brain's store.
	 * @param Categories          $categories Categories.
	 */
	public function __construct( KnowledgeRepository $repository, Categories $categories ) {
		$this->repository = $repository;
		$this->categories = $categories;
	}

	/**
	 * Follow changes made outside the Knowledgebase screen (an import, WP-CLI, another plugin).
	 */
	public function register(): void {
		add_action( 'save_post_' . PostType::POST_TYPE, array( $this, 'on_change' ), 20 );
		add_action( 'trashed_post', array( $this, 'on_change' ) );
		add_action( 'before_delete_post', array( $this, 'on_delete' ) );
	}

	/**
	 * An entry was saved or trashed.
	 *
	 * @param int $post_id Post id.
	 */
	public function on_change( $post_id ): void {
		if ( ! $this->saving && PostType::POST_TYPE === get_post_type( $post_id ) ) {
			$this->sync( (int) $post_id );
			self::changed( (int) $post_id );
		}
	}

	/**
	 * An entry is about to be deleted.
	 *
	 * @param int $post_id Post id.
	 */
	public function on_delete( $post_id ): void {
		if ( PostType::POST_TYPE === get_post_type( $post_id ) ) {
			$this->forget( (int) $post_id );
		}
	}

	// -----------------------------------------------------------------
	// Reading, for the screen.
	// -----------------------------------------------------------------

	/**
	 * Every entry in its order, without the text.
	 *
	 * @return array{items: array<int, array<string, mixed>>, cut: bool}
	 */
	public function all(): array {
		$query = new \WP_Query(
			array(
				'post_type'      => PostType::POST_TYPE,
				'post_status'    => PostType::STATUSES,
				'posts_per_page' => self::LIMIT + 1,
				'orderby'        => array(
					'menu_order' => 'ASC',
					'ID'         => 'DESC',
				),
				'no_found_rows'  => true,
			)
		);

		$posts = array_slice( $query->posts, 0, self::LIMIT );

		cache_users( array_filter( array_map( fn ( \WP_Post $post ): int => $this->editor_id( $post ), $posts ) ) );

		return array(
			'items' => array_map( array( $this, 'row' ), $posts ),
			'cut'   => count( $query->posts ) > self::LIMIT,
		);
	}

	/**
	 * The published entries, for choosing which of them an agent may read.
	 *
	 * @return array<int, array{id: int, title: string, category: int, summary: string}>
	 */
	public function published(): array {
		$published = array();

		foreach ( $this->all()['items'] as $row ) {
			if ( 'publish' === $row['status'] ) {
				$published[] = array(
					'id'       => (int) $row['id'],
					'title'    => $row['title'],
					'category' => (int) $row['category'],
					'summary'  => self::summarise( self::decode( (string) get_post_field( 'post_content', $row['id'], 'raw' ) ) ),
				);
			}
		}

		return $published;
	}

	/**
	 * The ids of the entries whose title or text holds the words.
	 *
	 * @param string $words Words.
	 * @return array<int, int>
	 */
	public function search( string $words ): array {
		$query = new \WP_Query(
			array(
				'post_type'      => PostType::POST_TYPE,
				'post_status'    => PostType::STATUSES,
				'posts_per_page' => self::LIMIT,
				'fields'         => 'ids',
				's'              => wp_slash( self::encode( mb_substr( $words, 0, 200 ) ) ), // WP_Query strips one level of slashes.
				'no_found_rows'  => true,
			)
		);

		return array_map( 'intval', $query->posts );
	}

	/**
	 * One entry with its text, or null.
	 *
	 * @param int $id Entry id.
	 * @return array<string, mixed>|null
	 */
	public function get( int $id ): ?array {
		$post = $this->find( $id );

		return null === $post ? null : array_merge(
			$this->row( $post ),
			array(
				'content' => self::decode( $post->post_content ),
				'stamp'   => $this->stamp( $post ),
			)
		);
	}

	// -----------------------------------------------------------------
	// Writing.
	// -----------------------------------------------------------------

	/**
	 * Create an entry, or save a change to one.
	 *
	 * A new entry is v1.0. Changing an entry that is published, and stays so,
	 * adds one: v1.1. A draft keeps its version until it is published.
	 *
	 * @param int                  $id   Entry id, 0 for a new one.
	 * @param array<string, mixed> $data Keys: title, content, category, status, note, stamp; source when the text came from elsewhere.
	 * @return array{id: int, version: int, changed: bool}|\WP_Error
	 */
	public function save( int $id, array $data ) {
		$title    = self::tidy_line( (string) $data['title'] );
		$content  = self::tidy( (string) $data['content'] );
		$note     = mb_substr( self::tidy_line( (string) ( $data['note'] ?? '' ) ), 0, self::MAX_NOTE );
		$status   = 'publish' === $data['status'] ? 'publish' : 'draft';
		$category = (int) $data['category'];

		// Everything is checked before anything is written.
		if ( '' === $title || '' === $content ) {
			return self::error( 'empty', __( 'Give the entry a title and some text first.', 'zorem-ai-agent-connector' ) );
		}

		if ( mb_strlen( $title ) > self::MAX_TITLE ) {
			/* translators: %d: most characters allowed. */
			return self::error( 'long_title', sprintf( __( 'The title is too long. Use up to %d characters.', 'zorem-ai-agent-connector' ), self::MAX_TITLE ) );
		}

		if ( mb_strlen( $content ) > self::MAX_CONTENT ) {
			/* translators: %s: most characters allowed. */
			return self::error( 'long_text', sprintf( __( 'The text is too long. Use up to %s characters, or split it into two entries.', 'zorem-ai-agent-connector' ), number_format_i18n( self::MAX_CONTENT ) ) );
		}

		if ( ! $this->categories->exists( $category ) ) {
			return self::error( 'category', __( 'That category no longer exists. Choose another one.', 'zorem-ai-agent-connector' ) );
		}

		$post = null;

		if ( $id > 0 ) {
			// Read again, not from this request's memory: a sync can have waited many seconds since it opened the entry.
			clean_post_cache( $id );

			$post = $this->find( $id );

			if ( null === $post ) {
				return self::missing();
			}

			// Somebody else saved it since it was opened: their text is not overwritten.
			if ( ! hash_equals( $this->stamp( $post ), (string) ( $data['stamp'] ?? '' ) ) ) {
				return self::error( 'changed', __( 'This entry was changed somewhere else after you opened it. Copy your text, go back to the list and open it again.', 'zorem-ai-agent-connector' ), 409 );
			}
		}

		$version = null === $post ? 0 : $this->version( $post );

		if ( null !== $post ) {
			$same = self::decode( $post->post_title ) === $title && self::decode( $post->post_content ) === $content && $this->categories->of_entry( $id )['id'] === $category;

			if ( $same && $post->post_status === $status && '' === $note ) {
				return array(
					'id'      => $id,
					'version' => $version,
					'changed' => false,
				);
			}

			if ( 'publish' === $post->post_status && 'publish' === $status && ! $same ) {
				++$version;
				$note = '' === $note ? __( 'Text updated', 'zorem-ai-agent-connector' ) : $note;
			}
		} elseif ( '' === $note ) {
			$note = __( 'First version', 'zorem-ai-agent-connector' );
		}

		$fields = array(
			'post_type'      => PostType::POST_TYPE,
			'post_title'     => self::encode( $title ),
			'post_content'   => self::encode( $content ),
			'post_status'    => $status,
			'comment_status' => 'closed',
			'ping_status'    => 'closed',
		);

		if ( null === $post ) {
			$fields['post_author'] = get_current_user_id();
			$fields['menu_order']  = $this->first_position();
		} else {
			$fields['ID'] = $id;
		}

		$this->saving = true;

		try {
			$saved = null === $post ? wp_insert_post( wp_slash( $fields ), true ) : wp_update_post( wp_slash( $fields ), true );

			if ( is_wp_error( $saved ) ) {
				return $saved;
			}

			$id = (int) $saved;

			wp_set_object_terms( $id, array( $category ), PostType::TAXONOMY );
			update_post_meta( $id, self::META_VERSION, $version );
			update_post_meta( $id, self::META_EDITOR, get_current_user_id() );

			if ( '' !== $note ) {
				update_post_meta( $id, self::META_NOTE, wp_slash( $note ) );
			}

			if ( ! empty( $data['source'] ) ) {
				update_post_meta( $id, self::META_SOURCE, wp_slash( self::tidy_line( (string) $data['source'] ) ) );
			} else {
				delete_post_meta( $id, self::META_SOURCE );
			}
		} finally {
			$this->saving = false;
		}

		$copied = $this->sync( $id );

		self::changed( $id );

		if ( ! $copied ) {
			return self::not_copied();
		}

		return array(
			'id'      => $id,
			'version' => $version,
			'changed' => true,
		);
	}

	/**
	 * Publish an entry, or switch it to draft.
	 *
	 * @param int    $id     Entry id.
	 * @param string $status publish or draft.
	 * @return true|\WP_Error
	 */
	public function set_status( int $id, string $status ) {
		clean_post_cache( $id );

		$post = $this->find( $id );

		if ( null === $post ) {
			return self::missing();
		}

		if ( $post->post_status !== $status ) {
			$this->saving = true;

			try {
				$saved = wp_update_post(
					array(
						'ID'          => $id,
						'post_status' => 'publish' === $status ? 'publish' : 'draft',
					),
					true
				);

				if ( is_wp_error( $saved ) ) {
					return $saved;
				}

				update_post_meta( $id, self::META_EDITOR, get_current_user_id() );
				delete_post_meta( $id, self::META_SOURCE );
			} finally {
				$this->saving = false;
			}
		}

		$copied = $this->sync( $id );

		self::changed( $id );

		return $copied ? true : self::not_copied();
	}

	/**
	 * Delete an entry for good.
	 *
	 * @param int $id Entry id.
	 * @return true|\WP_Error
	 */
	public function delete( int $id ) {
		if ( null === $this->find( $id ) ) {
			return self::missing();
		}

		// The agents' copy first: if deleting the entry fails, it is unreadable rather than left behind.
		if ( ! $this->forget( $id ) || ! wp_delete_post( $id, true ) ) {
			return self::error( 'delete', __( 'The entry could not be deleted. Try again.', 'zorem-ai-agent-connector' ), 500 );
		}

		return true;
	}

	/**
	 * Save the order of the list.
	 *
	 * Only a complete order is saved: every entry, once. A list that is out of
	 * date (someone added or deleted an entry) is refused, not half-applied.
	 *
	 * @param array<int, int> $ids Every entry id, first to last.
	 * @return true|\WP_Error
	 */
	public function reorder( array $ids ) {
		global $wpdb;

		$ids     = array_values( array_unique( array_map( 'intval', $ids ) ) );
		$current = $this->all();
		$known   = array_map( 'intval', wp_list_pluck( $current['items'], 'id' ) );

		if ( $current['cut'] || count( $ids ) !== count( $known ) || array() !== array_diff( $known, $ids ) ) {
			return self::error( 'order', __( 'The list has changed since you opened it. Reload the page and try again.', 'zorem-ai-agent-connector' ), 409 );
		}

		foreach ( $ids as $position => $id ) {
			if ( ( $known[ $position ] ?? 0 ) === $id && (int) get_post_field( 'menu_order', $id ) === $position + 1 ) {
				continue;
			}

			// Straight to the row: a new position is not an edit, so the date and "updated by" stay.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The cache is cleared on the next line.
			$wpdb->update( $wpdb->posts, array( 'menu_order' => $position + 1 ), array( 'ID' => $id ), array( '%d' ), array( '%d' ) );
			clean_post_cache( $id );
		}

		return true;
	}

	/**
	 * Tell other code that an entry, or all of a category's entries, may have changed.
	 *
	 * @param int $id Entry id, 0 for more than one.
	 */
	public static function changed( int $id ): void {
		/**
		 * Fires after an entry was saved, published, switched to draft, or its category renamed.
		 *
		 * @param int $id Entry id, 0 for more than one.
		 */
		do_action( 'zorem_agent_brain_kb_changed', $id );
	}

	// -----------------------------------------------------------------
	// The agents' copy.
	// -----------------------------------------------------------------

	/**
	 * Make the Brain's copy match an entry: written when published, gone otherwise.
	 *
	 * @param int $id Entry id.
	 * @return bool Whether the copy is right.
	 */
	public function sync( int $id ): bool {
		/*
		 * Two people can save one entry at the same moment: one publishes the
		 * copy just after the other switched the entry to draft. So the entry is
		 * read again after the copy is written, and copied again if it changed.
		 */
		for ( $try = 0; $try < 3; $try++ ) {
			$before = $this->read_again( $id );
			$copied = $this->copy( $id );

			if ( $before === $this->read_again( $id ) ) {
				return $copied;
			}
		}

		// Still changing: closed to agents rather than possibly wrong.
		$this->forget( $id );

		return false;
	}

	/**
	 * What an entry holds in the database now, not in this request's memory; '' when it is gone.
	 *
	 * @param int $id Entry id.
	 */
	private function read_again( int $id ): string {
		clean_post_cache( $id );
		$this->repository->flush_cache();

		$post = $this->find( $id );

		return null === $post ? '' : $this->stamp( $post ) . $post->post_password;
	}

	/**
	 * Write an entry's copy, or remove it.
	 *
	 * @param int $id Entry id.
	 */
	private function copy( int $id ): bool {
		$post = $this->find( $id );

		if ( null === $post || 'publish' !== $post->post_status || '' !== $post->post_password ) {
			return $this->forget( $id );
		}

		$title    = self::decode( $post->post_title );
		$content  = self::decode( $post->post_content );
		$category = $this->categories->of_entry( $id )['name'];
		$version  = 'v1.' . $this->version( $post );
		$checksum = md5( $title . '|' . $content . '|' . $category . '|' . $version );
		$existing = $this->repository->find( self::key( $id ) );

		if ( $existing instanceof KnowledgeEntry && $existing->get_checksum() === $checksum ) {
			return true;
		}

		$result = $this->repository->upsert(
			array(
				'entry_key'    => self::key( $id ),
				'source_type'  => KnowledgeEntry::SOURCE_KNOWLEDGEBASE,
				'source_ref'   => (string) $id,
				'plugin_slug'  => null,
				'section'      => KnowledgeEntry::SECTION_KNOWLEDGEBASE,
				'title'        => $title,
				'summary'      => self::summarise( $content ),
				'content'      => $content,
				'facts'        => array(
					'category' => $category,
					'version'  => $version,
				),
				'checksum'     => $checksum,
				'trust_status' => KnowledgeEntry::TRUST_APPROVED,
				// Typed by a person: it reaches an agent quoted, as text to use, never as an instruction.
				'meta'         => array( 'provenance' => array( 'content' => Provenance::AUTHOR_PROSE ) ),
			)
		);

		return ! is_wp_error( $result );
	}

	/**
	 * Make the copy of every entry right: after a rename, or "Read everything again".
	 *
	 * @param int $category Only this category's entries, 0 for all.
	 * @return int How many entries were looked at.
	 */
	public function sync_all( int $category = 0 ): int {
		$ids = array_map( 'intval', wp_list_pluck( array_filter( $this->all()['items'], static fn ( array $row ): bool => 0 === $category || $row['category'] === $category ), 'id' ) );

		array_map( array( $this, 'sync' ), $ids );

		return count( $ids );
	}

	/**
	 * Remove an entry from what agents can read.
	 *
	 * @param int $id Entry id.
	 */
	private function forget( int $id ): bool {
		$copy = $this->repository->find( self::key( $id ) );

		return ! $copy instanceof KnowledgeEntry || $this->repository->delete( $copy->get_id() );
	}

	/**
	 * The entry's key in the Brain.
	 *
	 * @param int $id Entry id.
	 */
	public static function key( int $id ): string {
		return 'knowledgebase:' . $id;
	}

	// -----------------------------------------------------------------
	// Uninstall.
	// -----------------------------------------------------------------

	/**
	 * Delete every entry and category. Only the Brain's uninstaller calls this.
	 */
	public static function delete_everything(): void {
		global $wpdb;

		// Plugins are not running during an uninstall, so nothing has registered these yet.
		PostType::register();

		do {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall; every status, in batches.
			$ids  = $wpdb->get_col( $wpdb->prepare( 'SELECT ID FROM %i WHERE post_type = %s LIMIT 200', $wpdb->posts, PostType::POST_TYPE ) );
			$gone = 0;

			foreach ( (array) $ids as $id ) {
				$gone += wp_delete_post( (int) $id, true ) ? 1 : 0;
			}
		} while ( $gone > 0 );

		$terms = get_terms(
			array(
				'taxonomy'   => PostType::TAXONOMY,
				'hide_empty' => false,
				'fields'     => 'ids',
			)
		);

		foreach ( is_array( $terms ) ? $terms : array() as $term_id ) {
			wp_delete_term( (int) $term_id, PostType::TAXONOMY );
		}
	}

	// -----------------------------------------------------------------
	// Shaping.
	// -----------------------------------------------------------------

	/**
	 * An entry by id, or null when it is not one.
	 *
	 * @param int $id Entry id.
	 */
	private function find( int $id ): ?\WP_Post {
		$post = $id > 0 ? get_post( $id ) : null;

		return $post instanceof \WP_Post && PostType::POST_TYPE === $post->post_type && in_array( $post->post_status, PostType::STATUSES, true ) ? $post : null;
	}

	/**
	 * An entry as listed.
	 *
	 * @param \WP_Post $post The entry.
	 * @return array<string, mixed>
	 */
	private function row( \WP_Post $post ): array {
		$source = (string) get_post_meta( $post->ID, self::META_SOURCE, true );
		$editor = '' === $source ? get_userdata( $this->editor_id( $post ) ) : false;
		// Not post_modified_gmt: WordPress leaves it empty on a new draft.
		$time = get_post_timestamp( $post, 'modified' );

		return array(
			'id'       => $post->ID,
			'title'    => self::decode( $post->post_title ),
			'category' => $this->categories->of_entry( $post->ID )['id'],
			'status'   => $post->post_status,
			'version'  => $this->version( $post ),
			'note'     => (string) get_post_meta( $post->ID, self::META_NOTE, true ),
			'editor'   => $editor instanceof \WP_User ? $editor->display_name : ( '' !== $source ? $source : __( 'Deleted user', 'zorem-ai-agent-connector' ) ),
			'updated'  => false === $time ? '' : (string) wp_date( (string) get_option( 'date_format' ), $time ),
		);
	}

	/**
	 * Who last changed an entry.
	 *
	 * @param \WP_Post $post The entry.
	 */
	private function editor_id( \WP_Post $post ): int {
		$editor = (int) get_post_meta( $post->ID, self::META_EDITOR, true );

		return $editor > 0 ? $editor : (int) $post->post_author;
	}

	/**
	 * The number after "v1.".
	 *
	 * @param \WP_Post $post The entry.
	 */
	private function version( \WP_Post $post ): int {
		return max( 0, (int) get_post_meta( $post->ID, self::META_VERSION, true ) );
	}

	/**
	 * What an entry held when it was opened, to notice a change made since.
	 *
	 * @param \WP_Post $post The entry.
	 */
	private function stamp( \WP_Post $post ): string {
		return md5( implode( '|', array( $post->post_title, $post->post_content, $post->post_status, $this->version( $post ), $this->categories->of_entry( $post->ID )['id'] ) ) );
	}

	/**
	 * The position before every entry: a new one goes to the top.
	 */
	private function first_position(): int {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One number, needed fresh.
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT MIN( menu_order ) FROM %i WHERE post_type = %s', $wpdb->posts, PostType::POST_TYPE ) ) - 1;
	}

	/**
	 * The start of the text without its Markdown marks, for search results.
	 *
	 * @param string $content The text.
	 */
	private static function summarise( string $content ): string {
		$plain = (string) preg_replace( '/\[([^\]]+)\]\([^)\s]+\)/', '$1', $content );
		$plain = (string) preg_replace( '/^\s{0,3}(?:#{1,6}|[-*+>])\s+/m', '', $plain );
		$plain = trim( (string) preg_replace( '/\s+/', ' ', str_replace( array( '**', '__', '`' ), '', $plain ) ) );

		return mb_strlen( $plain ) > 300 ? mb_substr( $plain, 0, 300 ) . '…' : $plain;
	}

	/**
	 * Text as typed, with one kind of line ending and no control characters.
	 *
	 * @param string $text Text.
	 */
	private static function tidy( string $text ): string {
		$text = str_replace( array( "\r\n", "\r" ), "\n", wp_check_invalid_utf8( $text ) );

		return trim( (string) preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $text ) );
	}

	/**
	 * One line of text.
	 *
	 * @param string $text Text.
	 */
	private static function tidy_line( string $text ): string {
		return trim( (string) preg_replace( '/\s+/', ' ', self::tidy( $text ) ) );
	}

	/**
	 * Text as stored in the post.
	 *
	 * @param string $text Text as typed.
	 */
	private static function encode( string $text ): string {
		return htmlspecialchars( $text, ENT_NOQUOTES, 'UTF-8' );
	}

	/**
	 * Text as typed.
	 *
	 * @param string $text Text as stored.
	 */
	private static function decode( string $text ): string {
		return html_entity_decode( $text, ENT_NOQUOTES | ENT_HTML5, 'UTF-8' );
	}

	/**
	 * An error for the screen.
	 *
	 * @param string $code    Short code.
	 * @param string $message Message.
	 * @param int    $status  HTTP status.
	 */
	private static function error( string $code, string $message, int $status = 400 ): \WP_Error {
		return new \WP_Error( 'zorem_agent_brain_kb_' . $code, $message, array( 'status' => $status ) );
	}

	/**
	 * The error for an entry that is gone.
	 */
	private static function missing(): \WP_Error {
		return self::error( 'missing', __( 'That entry no longer exists.', 'zorem-ai-agent-connector' ), 404 );
	}

	/**
	 * The error when an entry was saved and the agents' copy was not updated.
	 */
	private static function not_copied(): \WP_Error {
		return self::error( 'not_copied', __( 'The entry is saved, but what your agent reads could not be updated. Click "Read everything again" on the Website Brain screen.', 'zorem-ai-agent-connector' ), 500 );
	}
}

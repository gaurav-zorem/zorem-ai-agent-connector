<?php
/**
 * Words of the Knowledgebase screen.
 *
 * @package ZoremAgentBrain
 */

declare( strict_types=1 );

namespace ZoremAgentBrain\V1\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Every sentence assets/knowledgebase.js shows, translated here.
 */
final class KnowledgebaseText {

	/**
	 * Key => text.
	 *
	 * @return array<string, string>
	 */
	public static function all(): array {
		return array(
			'whoReads'        => __( 'Every agent can read your published entries. Keep private notes as Draft.', 'zorem-ai-agent-connector' ),
			'private'         => __( 'Private: visitors, search engines and the shopper chat can never read these entries.', 'zorem-ai-agent-connector' ),
			'categories'      => __( 'Categories', 'zorem-ai-agent-connector' ),
			'allEntries'      => __( 'All entries', 'zorem-ai-agent-connector' ),
			'manage'          => __( 'Manage categories', 'zorem-ai-agent-connector' ),
			'all'             => __( 'All', 'zorem-ai-agent-connector' ),
			'published'       => __( 'Published', 'zorem-ai-agent-connector' ),
			'draft'           => __( 'Draft', 'zorem-ai-agent-connector' ),
			'search'          => __( 'Search entries', 'zorem-ai-agent-connector' ),
			'add'             => __( 'Add entry', 'zorem-ai-agent-connector' ),
			'orderHint'       => __( 'Show All and clear the search to change the order.', 'zorem-ai-agent-connector' ),
			'cut'             => __( 'Only the first 500 entries are listed, so the order cannot be changed here.', 'zorem-ai-agent-connector' ),
			'drag'            => __( 'Drag to reorder', 'zorem-ai-agent-connector' ),
			/* translators: %s: entry title. */
			'actions'         => __( 'Actions for %s', 'zorem-ai-agent-connector' ),
			'edit'            => __( 'Edit', 'zorem-ai-agent-connector' ),
			'toDraft'         => __( 'Switch to draft', 'zorem-ai-agent-connector' ),
			'publish'         => __( 'Publish', 'zorem-ai-agent-connector' ),
			'up'              => __( 'Move up', 'zorem-ai-agent-connector' ),
			'down'            => __( 'Move down', 'zorem-ai-agent-connector' ),
			'delete'          => __( 'Delete', 'zorem-ai-agent-connector' ),
			'noMatch'         => __( 'No entries match', 'zorem-ai-agent-connector' ),
			'noMatchText'     => __( 'Try another word, category or filter.', 'zorem-ai-agent-connector' ),
			'emptyTitle'      => __( 'Write down what your agent should know', 'zorem-ai-agent-connector' ),
			'emptyText'       => __( 'Delivery times, how you handle returns, facts about your company. Your agent looks here before it answers.', 'zorem-ai-agent-connector' ),
			'addFirst'        => __( 'Add your first entry', 'zorem-ai-agent-connector' ),
			'newEntry'        => __( 'New entry', 'zorem-ai-agent-connector' ),
			'editEntry'       => __( 'Edit entry', 'zorem-ai-agent-connector' ),
			'title'           => __( 'Title', 'zorem-ai-agent-connector' ),
			'titleHint'       => __( 'For example: Delivery times and costs', 'zorem-ai-agent-connector' ),
			'text'            => __( 'Text', 'zorem-ai-agent-connector' ),
			'textHint'        => __( 'Write the facts in plain words. One topic per entry works best.', 'zorem-ai-agent-connector' ),
			'write'           => __( 'Write', 'zorem-ai-agent-connector' ),
			'preview'         => __( 'Preview', 'zorem-ai-agent-connector' ),
			'noPreview'       => __( 'Nothing to preview yet.', 'zorem-ai-agent-connector' ),
			'heading'         => __( 'Heading', 'zorem-ai-agent-connector' ),
			'bold'            => __( 'Bold', 'zorem-ai-agent-connector' ),
			'list'            => __( 'List', 'zorem-ai-agent-connector' ),
			'link'            => __( 'Link', 'zorem-ai-agent-connector' ),
			'secret'          => __( 'This text looks like it holds a password or key. Your agent gets the entry with that part removed. It is safer to delete it here.', 'zorem-ai-agent-connector' ),
			'category'        => __( 'Category', 'zorem-ai-agent-connector' ),
			'newCategory'     => __( '+ Add new category', 'zorem-ai-agent-connector' ),
			'categoryName'    => __( 'Category name', 'zorem-ai-agent-connector' ),
			'addCategory'     => __( 'Add', 'zorem-ai-agent-connector' ),
			'cancel'          => __( 'Cancel', 'zorem-ai-agent-connector' ),
			'categoryAdded'   => __( 'Category added.', 'zorem-ai-agent-connector' ),
			'categoryExists'  => __( 'That category already exists, so it is chosen.', 'zorem-ai-agent-connector' ),
			'whatChanged'     => __( 'What did you change?', 'zorem-ai-agent-connector' ),
			'whatChangedHint' => __( 'One line, for example: New prices', 'zorem-ai-agent-connector' ),
			/* translators: %s: version number, such as v1.2. */
			'savedAs'         => __( 'Saved as %s.', 'zorem-ai-agent-connector' ),
			'besideVersion'   => __( 'Shown beside the version.', 'zorem-ai-agent-connector' ),
			'update'          => __( 'Update', 'zorem-ai-agent-connector' ),
			'saveDraft'       => __( 'Save draft', 'zorem-ai-agent-connector' ),
			'readsNow'        => __( 'Your agent reads the new text right after you update.', 'zorem-ai-agent-connector' ),
			'draftHidden'     => __( 'Your agent cannot see a draft.', 'zorem-ai-agent-connector' ),
			'lastChange'      => __( 'Last change', 'zorem-ai-agent-connector' ),
			/* translators: 1: person, 2: date. */
			'updatedBy'       => __( 'Updated by %1$s, %2$s', 'zorem-ai-agent-connector' ),
			'deleteEntry'     => __( 'Delete entry', 'zorem-ai-agent-connector' ),
			'deleteTitle'     => __( 'Delete this entry?', 'zorem-ai-agent-connector' ),
			/* translators: %s: entry title. */
			'deleteText'      => __( '“%s” will be deleted and your agent can no longer read it. This cannot be undone.', 'zorem-ai-agent-connector' ),
			'deleted'         => __( 'Entry deleted.', 'zorem-ai-agent-connector' ),
			'needText'        => __( 'Give the entry a title and some text first.', 'zorem-ai-agent-connector' ),
			'publishedNow'    => __( 'Published. Your agent can read it now.', 'zorem-ai-agent-connector' ),
			/* translators: %s: version number, such as v1.2. */
			'updatedTo'       => __( 'Updated to %s.', 'zorem-ai-agent-connector' ),
			'unchanged'       => __( 'Nothing was changed.', 'zorem-ai-agent-connector' ),
			'draftSaved'      => __( 'Saved as a draft.', 'zorem-ai-agent-connector' ),
			'nowDraft'        => __( 'Switched to draft. Your agent can no longer read it.', 'zorem-ai-agent-connector' ),
			'orderSaved'      => __( 'Order saved.', 'zorem-ai-agent-connector' ),
			'categoryHelp'    => __( 'A category can be deleted once it has no entries. The first one always stays: new entries start there.', 'zorem-ai-agent-connector' ),
			'categoryFixed'   => __( 'Entries without a category go here', 'zorem-ai-agent-connector' ),
			'categoryUsed'    => __( 'Move its entries first', 'zorem-ai-agent-connector' ),
			/* translators: %s: category name. */
			'deleteCategory'  => __( 'Delete %s', 'zorem-ai-agent-connector' ),
			'countOne'        => __( '1 entry', 'zorem-ai-agent-connector' ),
			/* translators: %s: number of entries. */
			'countMany'       => __( '%s entries', 'zorem-ai-agent-connector' ),
			'newCategoryName' => __( 'New category', 'zorem-ai-agent-connector' ),
			'done'            => __( 'Done', 'zorem-ai-agent-connector' ),
			'close'           => __( 'Close', 'zorem-ai-agent-connector' ),
			'leaveTitle'      => __( 'Leave without saving?', 'zorem-ai-agent-connector' ),
			'leaveText'       => __( 'What you typed in this entry is not saved yet.', 'zorem-ai-agent-connector' ),
			'stay'            => __( 'Keep editing', 'zorem-ai-agent-connector' ),
			'leave'           => __( 'Leave without saving', 'zorem-ai-agent-connector' ),
			'failed'          => __( 'That did not work. Try again.', 'zorem-ai-agent-connector' ),
			'slow'            => __( 'The site took too long to answer. Check your connection and try again.', 'zorem-ai-agent-connector' ),
			'working'         => __( 'Working…', 'zorem-ai-agent-connector' ),
		);
	}
}

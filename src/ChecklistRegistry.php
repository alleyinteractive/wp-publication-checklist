<?php
/**
 * ChecklistRegistry class file
 *
 * @package wp-publication-checklist
 */

declare(strict_types=1);

namespace Alley\WP\PublicationChecklist;

/**
 * Holds the registered checklist items.
 */
final class ChecklistRegistry {
	/**
	 * Shared instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Items keyed by ID.
	 *
	 * @var array<string, ChecklistItem>
	 */
	private array $items = [];

	/**
	 * Get the shared instance.
	 */
	public static function instance(): self {
		return self::$instance ??= new self();
	}

	/**
	 * Register an item.
	 *
	 * @param ChecklistItem $item Item to register.
	 */
	public function register( ChecklistItem $item ): void {
		$this->items[ $item->id ] = $item;
	}

	/**
	 * Unregister an item.
	 *
	 * @param string $id Item ID.
	 */
	public function unregister( string $id ): void {
		unset( $this->items[ $id ] );
	}

	/**
	 * Whether any item applies to a post type.
	 *
	 * @param string $post_type Post type.
	 */
	public function has_items( string $post_type ): bool {
		return array_any( $this->items, fn ( ChecklistItem $item ): bool => in_array( $post_type, $item->post_types, true ) );
	}

	/**
	 * Run every item that applies to the post.
	 *
	 * @param PostSnapshot $snapshot The post as it would be saved.
	 * @return ChecklistResult[]
	 */
	public function evaluate( PostSnapshot $snapshot ): array {
		$items = array_filter(
			$this->items,
			fn ( ChecklistItem $item ): bool => in_array( $snapshot->post->post_type, $item->post_types, true ),
		);

		return array_values( array_map( fn ( ChecklistItem $item ): \Alley\WP\PublicationChecklist\ChecklistResult => $item->evaluate( $snapshot ), $items ) );
	}

	/**
	 * Get the results that prevent publication.
	 *
	 * @param PostSnapshot $snapshot The post as it would be saved.
	 * @return ChecklistResult[]
	 */
	public function get_blocking( PostSnapshot $snapshot ): array {
		return array_values(
			array_filter( $this->evaluate( $snapshot ), fn ( ChecklistResult $result ): bool => $result->is_blocking() )
		);
	}
}

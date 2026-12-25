<?php
/**
 * Checklist_Registry class file
 *
 * @package wp-publication-checklist
 */

declare(strict_types=1);

namespace Alley\WP\WP_Publication_Checklist;

/**
 * Holds the registered checklist items.
 */
final class Checklist_Registry {
	/**
	 * Shared instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Items keyed by ID.
	 *
	 * @var array<string, Checklist_Item>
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
	 * @param Checklist_Item $item Item to register.
	 */
	public function register( Checklist_Item $item ): void {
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
	 * Run every item that applies to the post.
	 *
	 * @param Post_Snapshot $snapshot The post as it would be saved.
	 * @return Checklist_Result[]
	 */
	public function evaluate( Post_Snapshot $snapshot ): array {
		$items = array_filter(
			$this->items,
			fn ( Checklist_Item $item ): bool => in_array( $snapshot->post->post_type, $item->post_types, true ),
		);

		return array_values( array_map( fn ( Checklist_Item $item ): \Alley\WP\WP_Publication_Checklist\Checklist_Result => $item->evaluate( $snapshot ), $items ) );
	}

	/**
	 * Get the results that prevent publication.
	 *
	 * @param Post_Snapshot $snapshot The post as it would be saved.
	 * @return Checklist_Result[]
	 */
	public function get_blocking( Post_Snapshot $snapshot ): array {
		return array_values(
			array_filter( $this->evaluate( $snapshot ), fn ( Checklist_Result $result ): bool => $result->is_blocking() )
		);
	}
}

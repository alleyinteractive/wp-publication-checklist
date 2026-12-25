<?php
/**
 * Checklist_Item class file
 *
 * @package wp-publication-checklist
 */

declare(strict_types=1);

namespace Alley\WP\WP_Publication_Checklist;

use Closure;
use WP_Error;

/**
 * A step in the publication checklist.
 */
final readonly class Checklist_Item {
	/**
	 * Constructor.
	 *
	 * @param string                                  $id          Unique ID.
	 * @param string                                  $label       Label shown to the author.
	 * @param Closure(Post_Snapshot): (bool|WP_Error) $callback    Check to run.
	 * @param string                                  $description Help text.
	 * @param bool                                    $required    Whether a failure prevents publication.
	 * @param string[]                                $post_types  Post types the item applies to.
	 */
	public function __construct(
		public string $id,
		public string $label,
		public Closure $callback,
		public string $description = '',
		public bool $required = true,
		public array $post_types = [ 'post' ],
	) {}

	/**
	 * Run the check.
	 *
	 * @param Post_Snapshot $snapshot The post as it would be saved.
	 */
	public function evaluate( Post_Snapshot $snapshot ): Checklist_Result {
		$result = ( $this->callback )( $snapshot );

		return new Checklist_Result(
			item: $this,
			passed: true === $result,
			message: $result instanceof WP_Error ? $result->get_error_message() : '',
		);
	}
}

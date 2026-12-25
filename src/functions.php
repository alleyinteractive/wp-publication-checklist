<?php
/**
 * Public API for registering checklist items.
 *
 * @package wp-publication-checklist
 */

declare(strict_types=1);

namespace Alley\WP\WP_Publication_Checklist;

use Closure;
use WP_Error;

/**
 * Register a checklist item. Registering an ID again replaces the earlier item.
 *
 * @param string                                   $id          Unique ID, such as `my-plugin/featured-image`.
 * @param string                                   $label       Label shown to the author.
 * @param callable(Post_Snapshot): (bool|WP_Error) $callback    Returns true when the item passes. Return a WP_Error to explain a failure.
 * @param string                                   $description Optional help text.
 * @param bool                                     $required    Whether a failure prevents publication.
 * @param string[]                                 $post_types  Post types the item applies to.
 */
function register_checklist_item(
	string $id,
	string $label,
	callable $callback,
	string $description = '',
	bool $required = true,
	array $post_types = [ 'post' ],
): void {
	Checklist_Registry::instance()->register(
		new Checklist_Item( $id, $label, Closure::fromCallable( $callback ), $description, $required, $post_types )
	);
}

/**
 * Unregister a checklist item.
 *
 * @param string $id Item ID.
 */
function unregister_checklist_item( string $id ): void {
	Checklist_Registry::instance()->unregister( $id );
}

<?php
/**
 * The main plugin function
 *
 * @package wp-publication-checklist
 */

declare(strict_types=1);

namespace Alley\WP\WP_Publication_Checklist;

use Alley\WP\Features\Group;

/**
 * Instantiate the plugin.
 */
function main(): void {
	$registry = Checklist_Registry::instance();

	$plugin = new Group(
		new Features\Register_Block_Manifest(),
		new Features\Load_Entries( cache: 'local' !== wp_get_environment_type() ),
		new Features\Classic_Editor( $registry ),
		new Features\Enforce_Checklist( $registry ),
		new Features\Rest_Endpoint( $registry ),
	);

	$plugin->boot();
}

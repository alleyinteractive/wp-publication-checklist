<?php
/**
 * Feature interface file
 *
 * @package wp-publication-checklist
 */

declare(strict_types=1);

namespace Alley\WP\PublicationChecklist;

/**
 * A part of the plugin that adds its own hooks.
 */
interface Feature {
	/**
	 * Boot the feature.
	 */
	public function boot(): void;
}

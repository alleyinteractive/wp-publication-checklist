<?php

/**
 * The main plugin function
 */

declare(strict_types=1);

namespace Alley\WP\PublicationChecklist;

/**
 * Instantiate the plugin.
 */
function main(): void
{
    $features = [
        new Features\RegisterBlockManifest,
        new Features\LoadEntries(cache: wp_get_environment_type() !== 'local'),
    ];

    foreach ($features as $feature) {
        $feature->boot();
    }
}

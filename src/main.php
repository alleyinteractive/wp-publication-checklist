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
    $registry = ChecklistRegistry::instance();

    $features = [
        new Features\RegisterBlockManifest,
        new Features\LoadEntries(cache: wp_get_environment_type() !== 'local'),
        new Features\ClassicEditor($registry),
        new Features\EnforceChecklist($registry),
        new Features\RestEndpoint($registry),
    ];

    foreach ($features as $feature) {
        $feature->boot();
    }

    add_action(
        'init',
        function (): void {
            /**
             * Fires when checklist items should be registered, after post types and taxonomies are.
             */
            do_action('wp_publication_checklist_init');
        },
        20
    );
}

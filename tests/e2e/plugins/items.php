<?php

/**
 * Plugin Name: Test Checklist Items
 * Description: One required item, and two optional ones that read terms and the featured image.
 */

declare(strict_types=1);

namespace Alley\WP\PublicationChecklist\Tests\E2E\Items;

use Alley\WP\PublicationChecklist\PostSnapshot;
use WP_Error;

use function Alley\WP\PublicationChecklist\register_checklist_item;

add_action('wp_publication_checklist_init', function (): void {
    register_checklist_item(
        id: 'test/summary',
        label: 'Has a summary',
        callback: fn (PostSnapshot $snapshot): bool|WP_Error => $snapshot->post->post_excerpt !== ''
            ? true
            : new WP_Error('no_summary', 'Write an excerpt.'),
    );

    register_checklist_item(
        id: 'test/tag',
        label: 'Has a tag',
        callback: fn (PostSnapshot $snapshot): bool => $snapshot->terms('post_tag') !== [],
        description: 'Tags help readers find the story.',
        required: false,
    );

    register_checklist_item(
        id: 'test/image',
        label: 'Has a featured image',
        callback: fn (PostSnapshot $snapshot): bool => $snapshot->featuredMedia() !== 0,
        required: false,
    );
});

<?php

/**
 * Plugin Name: Test Changed Items
 * Description: Removes the tag item, and adds a required item to pages.
 */

declare(strict_types=1);

namespace Alley\WP\PublicationChecklist\Tests\E2E\ChangedItems;

use Alley\WP\PublicationChecklist\PostSnapshot;

use function Alley\WP\PublicationChecklist\register_checklist_item;
use function Alley\WP\PublicationChecklist\unregister_checklist_item;

add_action('wp_publication_checklist_init', function (): void {
    unregister_checklist_item('test/tag');

    register_checklist_item(
        id: 'test/page-content',
        label: 'Has content',
        callback: fn (PostSnapshot $snapshot): bool => $snapshot->post->post_content !== '',
        postTypes: ['page'],
    );
}, 20);

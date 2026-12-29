<?php

/**
 * Plugin Name: Test Shared Item
 * Description: A PHP item with the same ID as the one in the Test React Item plugin.
 */

declare(strict_types=1);

namespace Alley\WP\PublicationChecklist\Tests\E2E\SharedItem;

use Alley\WP\PublicationChecklist\PostSnapshot;
use WP_Error;

use function Alley\WP\PublicationChecklist\register_checklist_item;

add_action('wp_publication_checklist_init', function (): void {
    register_checklist_item(
        id: 'test/headline',
        label: 'Has a good headline',
        callback: fn (PostSnapshot $snapshot): bool|WP_Error => str_contains($snapshot->post->post_title, 'TK')
            ? new WP_Error('placeholder', 'Replace TK in the headline.')
            : true,
    );
});

<?php

/**
 * Plugin Name: Test Meta Box
 * Description: A required item that reads post meta, and a classic editor meta box to edit it.
 */

declare(strict_types=1);

namespace Alley\WP\PublicationChecklist\Tests\E2E\MetaBox;

use Alley\WP\PublicationChecklist\PostSnapshot;
use WP_Post;

use function Alley\WP\PublicationChecklist\register_checklist_item;

add_action('wp_publication_checklist_init', function (): void {
    register_post_meta('post', 'test_source', [
        'show_in_rest' => true,
        'single' => true,
        'type' => 'string',
    ]);

    register_checklist_item(
        id: 'test/source',
        label: 'Has a source',
        callback: fn (PostSnapshot $snapshot): bool => (string) $snapshot->meta('test_source') !== '',
    );
});

add_action('add_meta_boxes_post', function (): void {
    add_meta_box('test-source', 'Source', function (WP_Post $post): void {
        printf(
            '<label>Story source <input name="test_source" value="%s"></label>',
            esc_attr((string) get_post_meta($post->ID, 'test_source', true)),
        );
    }, 'post', 'normal', 'default', ['__back_compat_meta_box' => true]);
});

add_action('save_post_post', function (int $id): void {
    if (isset($_POST['test_source'])) {
        update_post_meta($id, 'test_source', sanitize_text_field(wp_unslash($_POST['test_source'])));
    }
});

<?php

/**
 * Plugin Name: Test React Item
 * Description: A required item that only runs in the browser.
 */

declare(strict_types=1);

namespace Alley\WP\PublicationChecklist\Tests\E2E\ReactItem;

add_action('admin_enqueue_scripts', function (string $hook): void {
    if (! in_array($hook, ['post.php', 'post-new.php'], true)) {
        return;
    }

    $isBlockEditor = (bool) get_current_screen()?->is_block_editor();

    wp_enqueue_script(
        'test-react-item',
        plugins_url('react-item.js', __FILE__),
        [
            'wp-publication-checklist',
            'wp-element',
            ...($isBlockEditor ? ['wp-data', 'wp-editor', 'wp-plugins'] : ['wp-dom-ready']),
        ],
        (string) filemtime(__DIR__.'/react-item.js'),
        true,
    );
});

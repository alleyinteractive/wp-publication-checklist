<?php

/**
 * Plugin Name: Test Exemptions
 * Description: Publishes a failing post from cron, an import, and an ordinary request.
 */

declare(strict_types=1);

namespace Alley\WP\PublicationChecklist\Tests\E2E\Exemptions;

function publish(string $title): void
{
    wp_insert_post(['post_title' => $title, 'post_status' => 'publish']);
}

add_action('test_cron_publish', fn () => publish('From cron'));

add_action('admin_post_test_schedule', function (): void {
    wp_schedule_single_event(time() - 1, 'test_cron_publish');
});

add_action('admin_post_test_import', function (): void {
    define('WP_IMPORTING', true);
    publish('From an import');
});

add_action('admin_post_test_insert', fn () => publish('From a request'));

<?php

/**
 * Plugin Name: Test Enforce Filter
 * Description: Skips the checklist for posts with a title that starts with "Wire:".
 */

declare(strict_types=1);

namespace Alley\WP\PublicationChecklist\Tests\E2E\EnforceFilter;

use WP_Post;

add_filter(
    'wp_publication_checklist_enforce',
    fn (bool $enforce, WP_Post $post): bool => $enforce && ! str_starts_with($post->post_title, 'Wire:'),
    10,
    2,
);

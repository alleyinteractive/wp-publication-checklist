<?php

/**
 * Plugin Name: Test Bypass
 * Description: Lets administrators publish while required items fail.
 */

declare(strict_types=1);

namespace Alley\WP\PublicationChecklist\Tests\E2E\Bypass;

add_filter('user_has_cap', fn (array $caps): array => [
    ...$caps,
    'bypass_publication_checklist' => $caps['manage_options'] ?? false,
]);

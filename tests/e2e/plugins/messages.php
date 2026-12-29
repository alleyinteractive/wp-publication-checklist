<?php

/**
 * Plugin Name: Test Messages
 * Description: Replaces the text that authors see.
 */

declare(strict_types=1);

namespace Alley\WP\PublicationChecklist\Tests\E2E\Messages;

add_filter('wp_publication_checklist_messages', fn (array $messages): array => [
    ...$messages,
    'title' => 'Before you publish',
    'ready' => 'Good to go!',
    'needs_attention' => 'Still to do: %d',
    'required' => 'Must have',
    'optional' => 'Nice to have',
    'blocked' => 'Hold on. Missing: %s',
    'not_published' => '%1$s is on hold. Missing: %2$s',
]);

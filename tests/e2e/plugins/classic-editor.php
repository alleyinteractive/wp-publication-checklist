<?php

/**
 * Plugin Name: Test Classic Editor
 * Description: Turns off the block editor and shows the excerpt box, which WordPress hides by default.
 */

declare(strict_types=1);

namespace Alley\WP\PublicationChecklist\Tests\E2E\ClassicEditor;

add_filter('use_block_editor_for_post', '__return_false');
add_filter('default_hidden_meta_boxes', fn (array $hidden): array => array_diff($hidden, ['postexcerpt']));

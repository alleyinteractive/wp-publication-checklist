<?php

/**
 * RegisterBlockManifest class file
 */

declare(strict_types=1);

namespace Alley\WP\PublicationChecklist\Features;

use Alley\WP\PublicationChecklist\Feature;

/**
 * Register WordPress Blocks from the `block-manifest.php` file.
 */
class RegisterBlockManifest implements Feature
{
    /**
     * Boot the feature.
     */
    public function boot(): void
    {
        add_action('init', $this->registerBlocksFromManifest(...));
    }

    /**
     * Register blocks from the `blocks-manifest.php` file.
     */
    public function registerBlocksFromManifest(): void
    {
        if (! file_exists(WP_PUBLICATION_CHECKLIST_DIR.'/build/blocks-manifest.php')) {
            return;
        }

        /**
         * Registers the block(s) metadata from the `blocks-manifest.php` and registers the block type(s)
         * based on the registered block metadata.
         * Added in WordPress 6.8 to simplify the block metadata registration process added in WordPress 6.7.
         *
         * @see https://make.wordpress.org/core/2025/03/13/more-efficient-block-type-registration-in-6-8/
         */
        if (function_exists('wp_register_block_types_from_metadata_collection')) {
            wp_register_block_types_from_metadata_collection(WP_PUBLICATION_CHECKLIST_DIR.'/build', WP_PUBLICATION_CHECKLIST_DIR.'/build/blocks-manifest.php');

            return;
        }

        /**
         * Registers the block(s) metadata from the `blocks-manifest.php` file.
         * Added to WordPress 6.7 to improve the performance of block type registration.
         *
         * @see https://make.wordpress.org/core/2024/10/17/new-block-type-registration-apis-to-improve-performance-in-wordpress-6-7/
         */
        if (function_exists('wp_register_block_metadata_collection')) {
            wp_register_block_metadata_collection(WP_PUBLICATION_CHECKLIST_DIR.'/build', WP_PUBLICATION_CHECKLIST_DIR.'/build/blocks-manifest.php');
        }

        /**
         * Registers the block type(s) in the `blocks-manifest.php` file.
         *
         * @see https://developer.wordpress.org/reference/functions/register_block_type/
         *
         * @var array<string, array<string, mixed>> $manifestData The blocks manifest data.
         */
        $manifestData = require WP_PUBLICATION_CHECKLIST_DIR.'/build/blocks-manifest.php';

        foreach (array_keys($manifestData) as $blockType) {
            register_block_type(WP_PUBLICATION_CHECKLIST_DIR."/build/{$blockType}");
        }
    }
}

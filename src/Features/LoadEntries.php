<?php

/**
 * LoadEntries class file
 */

declare(strict_types=1);

namespace Alley\WP\PublicationChecklist\Features;

use Alley\WP\PublicationChecklist\Feature;

use function Alley\WP\PublicationChecklist\validate_path;

/**
 * Load the built entries from the build directory.
 *
 * Entries that include a `index.php` file will be loaded.
 */
class LoadEntries implements Feature
{
    /**
     * Constructor.
     *
     * @param  bool  $cache  Whether to use APCu caching for entry files. Default true.
     */
    public function __construct(public readonly bool $cache = false) {}

    /**
     * Boot the feature.
     */
    public function boot(): void
    {
        foreach ($this->getEntryFiles() as $path) {
            if (validate_path($path)) {
                require_once $path;
            }
        }
    }

    /**
     * Get the list of entry files.
     *
     * Uses APCu caching if available.
     *
     * @return string[] List of entry file paths.
     */
    protected function getEntryFiles(): array
    {
        if ($this->cache && function_exists('apcu_fetch')) {
            /**
             * Retrieve the entries from the APCu cache.
             *
             * @var string[]|false
             */
            $cache = apcu_fetch('wp_publication_checklist_entries');

            if (is_array($cache)) {
                return $cache;
            }
        }

        $files = glob(WP_PUBLICATION_CHECKLIST_DIR.'/build/**/index.php') ?: [];

        if ($this->cache && function_exists('apcu_store')) {
            apcu_store('wp_publication_checklist_entries', $files, HOUR_IN_SECONDS);
        }

        return $files;
    }
}

<?php

/**
 * Contains functions for working with assets (primarily JavaScript).
 */

namespace Alley\WP\PublicationChecklist;

/**
 * Validate file paths to prevent a PHP error if a file doesn't exist.
 *
 * @param  string  $path  The file path to validate.
 * @return bool True if the path is valid and the file exists.
 */
function validate_path(string $path): bool
{
    return (validate_file($path) === 0 || validate_file($path) === 2) && file_exists($path);
}

/**
 * Get the entry points directory path or public URL.
 *
 * @param  string  $dirEntryName  The directory name where the entry point was defined.
 * @param  bool  $dir  Optional. Whether to return the directory path or the plugin URL path. Defaults to false (returns URL).
 */
function get_entry_dir_path(string $dirEntryName, bool $dir = false): string
{
    // The relative path from the plugin root.
    $assetBuildDir = "/build/{$dirEntryName}/";
    // Set the absolute file path from the root directory.
    $assetDirPath = WP_PUBLICATION_CHECKLIST_DIR.$assetBuildDir;

    if (validate_path($assetDirPath)) {
        // Negotiate the base path.
        return $dir
            ? $assetDirPath
            : plugins_url($assetBuildDir, __DIR__);
    }

    return '';
}

/**
 * Get the assets dependencies and version.
 *
 * @param  string  $dirEntryName  The entry point directory name.
 * @return array{dependencies?: non-empty-string[], version?: string}
 */
function get_entry_asset_map(string $dirEntryName): array
{
    $basePath = get_entry_dir_path($dirEntryName, true);

    if ($basePath !== '' && $basePath !== '0') {
        $assetFilePath = trailingslashit($basePath).'index.asset.php';

        if (validate_path($assetFilePath)) {
            $assetMap = include $assetFilePath;

            return is_array($assetMap) ? $assetMap : []; // @phpstan-ignore-line returns array
        }
    }

    return [];
}

/**
 * Get the dependency array for a given asset.
 *
 * @param  string  $dirEntryName  The entry point directory name.
 * @return array<non-empty-string> The asset's dependency array.
 */
function get_asset_dependency_array(string $dirEntryName): array
{
    $assetArr = get_entry_asset_map($dirEntryName);

    return $assetArr['dependencies'] ?? [];
}

/**
 * Get the version hash for a given asset.
 *
 * @param  string  $dirEntryName  The entry point directory name.
 * @return string The asset's version hash.
 */
function get_asset_version(string $dirEntryName): string
{
    $assetArr = get_entry_asset_map($dirEntryName);

    return $assetArr['version'] ?? '1.0';
}

/**
 * Get the public url for the assets entry file.
 *
 * @param  string  $dirEntryName  The entry point directory name.
 * @param  string  $filename  The asset file name including the file type extension to get the public path for.
 * @return string The public URL to the asset, empty string otherwise.
 */
function get_entry_asset_url(string $dirEntryName, ?string $filename = 'index.js'): string
{
    if (in_array($filename, [null, '', '0'], true)) {
        return '';
    }

    if (validate_path(trailingslashit(get_entry_dir_path($dirEntryName, true)).$filename)) {
        $entryBaseUrl = get_entry_dir_path($dirEntryName);

        if ($entryBaseUrl !== '' && $entryBaseUrl !== '0') {
            return trailingslashit($entryBaseUrl).$filename;
        }
    }

    return '';
}

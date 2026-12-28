<?php
/**
 * Plugin Name: WP Publication Checklist
 * Plugin URI: https://github.com/alleyinteractive/wp-publication-checklist
 * Description: Block publication until required checklist items pass.
 * Version: 0.1.0
 * Author: Alley
 * Author URI: https://alley.com
 * Requires at least: 7.1
 * Requires PHP: 8.4
 * Tested up to: 7.2
 *
 * Text Domain: wp-publication-checklist
 * Domain Path: /languages/
 */

namespace Alley\WP\PublicationChecklist;

use Composer\InstalledVersions;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Root directory to this plugin.
 */
define('WP_PUBLICATION_CHECKLIST_DIR', __DIR__);

/* Start Composer Loader */

// Check if Composer is installed (remove if Composer is not required for your plugin).
if (! file_exists(__DIR__.'/vendor/autoload.php')) {
    // Will also check for the presence of an already loaded Composer autoloader
    // to see if the Composer dependencies have been installed in a parent
    // folder. This is useful for when the plugin is loaded as a Composer
    // dependency in a larger project.
    if (! class_exists(InstalledVersions::class)) {
        \add_action(
            'admin_notices',
            function () {
                ?>
				<div class="notice notice-error">
					<p><?php esc_html_e('Composer is not installed and wp-publication-checklist cannot load. Try using a `*-built` branch if the plugin is being loaded as a submodule.', 'wp-publication-checklist'); ?></p>
				</div>
				<?php
            }
        );

        return;
    }
} else {
    // Load Composer dependencies.
    require_once __DIR__.'/vendor/autoload.php';
}

/* End Composer Loader */

// Load the plugin's main files.
require_once __DIR__.'/src/assets.php';
require_once __DIR__.'/src/functions.php';
require_once __DIR__.'/src/main.php';

main();

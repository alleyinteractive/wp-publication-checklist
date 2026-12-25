<?php
/**
 * Editor_Assets class file
 *
 * @package wp-publication-checklist
 */

declare(strict_types=1);

namespace Alley\WP\WP_Publication_Checklist\Features;

use Alley\WP\Types\Feature;

use function Alley\WP\WP_Publication_Checklist\get_asset_dependency_array;
use function Alley\WP\WP_Publication_Checklist\get_asset_version;
use function Alley\WP\WP_Publication_Checklist\get_entry_asset_url;

/**
 * Loads the checklist in the post editor.
 */
final class Editor_Assets implements Feature {
	/**
	 * Script and style handle. Scripts that register items depend on it.
	 */
	public const string HANDLE = 'wp-publication-checklist';

	/**
	 * Boot the feature.
	 */
	public function boot(): void {
		add_action( 'init', $this->register( ... ) );
		add_action( 'enqueue_block_editor_assets', $this->enqueue( ... ) );
	}

	/**
	 * Register the assets.
	 */
	private function register(): void {
		$src     = get_entry_asset_url( 'checklist' );
		$version = get_asset_version( 'checklist' );

		if ( '' === $src ) {
			return;
		}

		wp_register_script( self::HANDLE, $src, get_asset_dependency_array( 'checklist' ), $version, true );
		wp_set_script_translations( self::HANDLE, 'wp-publication-checklist' );
		wp_register_style( self::HANDLE, get_entry_asset_url( 'checklist', 'index.css' ), [], $version );
	}

	/**
	 * Enqueue the assets.
	 */
	private function enqueue(): void {
		if ( 'post' === get_current_screen()?->base ) {
			wp_enqueue_script( self::HANDLE );
			wp_enqueue_style( self::HANDLE );
		}
	}
}

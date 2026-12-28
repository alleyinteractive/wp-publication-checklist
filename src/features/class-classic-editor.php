<?php
/**
 * Classic_Editor class file
 *
 * @package wp-publication-checklist
 */

declare(strict_types=1);

namespace Alley\WP\Publication_Checklist\Features;

use Alley\WP\Types\Feature;
use Alley\WP\Publication_Checklist\Checklist_Registry;
use Alley\WP\Publication_Checklist\Checklist_Result;
use Alley\WP\Publication_Checklist\Messages;
use Alley\WP\Publication_Checklist\Post_Snapshot;
use WP_Post;

/**
 * Adds the checklist to the classic editor as a meta box.
 */
final readonly class Classic_Editor implements Feature {
	/**
	 * Constructor.
	 *
	 * @param Checklist_Registry $registry Registered items.
	 */
	public function __construct( private Checklist_Registry $registry ) {}

	/**
	 * Boot the feature.
	 */
	public function boot(): void {
		add_action( 'add_meta_boxes', $this->add_meta_box( ... ) );
	}

	/**
	 * Add the meta box.
	 *
	 * @param string $post_type Post type being edited.
	 */
	private function add_meta_box( string $post_type ): void {
		if ( ! $this->registry->has_items( $post_type ) || get_current_screen()?->is_block_editor() ) {
			return;
		}

		add_meta_box(
			'wp-publication-checklist',
			Messages::get( 'title', __( 'Publication checklist', 'wp-publication-checklist' ) ),
			$this->render( ... ),
			$post_type,
			'side',
			'high',
			[ '__back_compat_meta_box' => true ],
		);

		wp_enqueue_script( 'wp-publication-checklist-classic-js' );
		wp_enqueue_style( 'wp-publication-checklist' );
	}

	/**
	 * Render the meta box. The script reads its first results from here, so they show without a request.
	 *
	 * @param WP_Post $post Post being edited.
	 */
	private function render( WP_Post $post ): void {
		$snapshot = Post_Snapshot::from_postarr( $post, [], [] );
		$settings = [
			'canPublish' => current_user_can( 'publish_post', $post->ID ),
			'postId'     => $post->ID,
			'postType'   => $post->post_type,
			'status'     => $post->post_status,
			'checklist'  => [
				'enforced' => Enforce_Checklist::is_enforced( $post ),
				'items'    => array_map( fn ( Checklist_Result $result ): array => $result->to_array(), $this->registry->evaluate( $snapshot ) ),
			],
		];

		printf(
			'<div id="wp-publication-checklist-root" data-settings="%s"></div>',
			esc_attr( (string) wp_json_encode( $settings ) ),
		);
	}
}

<?php
/**
 * Rest_Endpoint class file
 *
 * @package wp-publication-checklist
 */

declare(strict_types=1);

namespace Alley\WP\WP_Publication_Checklist\Features;

use Alley\WP\Types\Feature;
use Alley\WP\WP_Publication_Checklist\Checklist_Registry;
use Alley\WP\WP_Publication_Checklist\Checklist_Result;
use Alley\WP\WP_Publication_Checklist\Post_Snapshot;
use WP_Error;
use WP_Post;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

/**
 * Lets the editor run the PHP checks against unsaved changes.
 */
final readonly class Rest_Endpoint implements Feature {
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
		add_action( 'rest_api_init', $this->register_route( ... ) );
	}

	/**
	 * Register the route.
	 */
	private function register_route(): void {
		register_rest_route(
			'wp-publication-checklist/v1',
			'/posts/(?P<id>\d+)/check',
			[
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => $this->check( ... ),
				'permission_callback' => fn ( WP_REST_Request $request ) => current_user_can( 'edit_post', self::get_id( $request ) ),
				'args'                => [
					'id' => [
						'type'     => 'integer',
						'required' => true,
					],
				],
			]
		);
	}

	/**
	 * Check a post. The body takes the same fields as a request to save the post.
	 *
	 * @param WP_REST_Request $request Request.
	 *
	 * @phpstan-param WP_REST_Request<array<string, mixed>> $request
	 */
	private function check( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$post = get_post( self::get_id( $request ) );

		if ( ! $post instanceof WP_Post ) {
			return new WP_Error( 'rest_post_invalid_id', __( 'Invalid post ID.', 'wp-publication-checklist' ), [ 'status' => 404 ] );
		}

		$fields = [];

		foreach ( [
			'title'   => 'post_title',
			'content' => 'post_content',
			'excerpt' => 'post_excerpt',
			'slug'    => 'post_name',
			'status'  => 'post_status',
			'date'    => 'post_date',
			'author'  => 'post_author',
			'parent'  => 'post_parent',
		] as $param => $field ) {
			$value = $request[ $param ];
			$value = is_array( $value ) ? ( $value['raw'] ?? null ) : $value;

			if ( is_scalar( $value ) ) {
				$fields[ $field ] = $value;
			}
		}

		// The classic editor sends its form fields, which hold term names and taxonomies that REST does not know about.
		$snapshot = is_array( $request['tax_input'] )
			? Post_Snapshot::from_postarr(
				$post,
				$fields,
				[
					'tax_input'     => $request['tax_input'],
					'_thumbnail_id' => $request['featured_media'],
				]
			)
			: Post_Snapshot::from_request( $post, $fields, $request );

		return new WP_REST_Response(
			[
				'enforced' => Enforce_Checklist::is_enforced( $snapshot->post ),
				'items'    => array_map(
					fn ( Checklist_Result $result ): array => $result->to_array(),
					$this->registry->evaluate( $snapshot ),
				),
			]
		);
	}

	/**
	 * Get the post ID from the request.
	 *
	 * @param WP_REST_Request $request Request.
	 *
	 * @phpstan-param WP_REST_Request<array<string, mixed>> $request
	 */
	private static function get_id( WP_REST_Request $request ): int {
		return is_numeric( $request['id'] ) ? (int) $request['id'] : 0;
	}
}

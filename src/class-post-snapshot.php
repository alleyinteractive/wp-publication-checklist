<?php
/**
 * Post_Snapshot class file
 *
 * @package wp-publication-checklist
 */

declare(strict_types=1);

namespace Alley\WP\WP_Publication_Checklist;

use WP_Post;
use WP_REST_Request;
use WP_Term;

/**
 * A post with its unsaved changes applied.
 *
 * Checks run before the save, so meta, terms, and the featured image read
 * straight from the database would be out of date.
 */
final readonly class Post_Snapshot {
	/**
	 * Constructor.
	 *
	 * @param WP_Post                         $post           Post with unsaved fields applied.
	 * @param array<string, mixed>            $meta           Unsaved meta, keyed by meta key.
	 * @param array<string, list<int|string>> $terms          Unsaved terms, keyed by taxonomy.
	 * @param int|null                        $featured_media Unsaved featured image ID.
	 */
	public function __construct(
		public WP_Post $post,
		private array $meta = [],
		private array $terms = [],
		private ?int $featured_media = null,
	) {}

	/**
	 * Create a snapshot from a REST request to save a post.
	 *
	 * @param WP_Post|null         $existing Post being updated.
	 * @param array<string, mixed> $fields   Unsaved post fields.
	 * @param WP_REST_Request      $request  Request holding the unsaved meta, terms, and featured image.
	 *
	 * @phpstan-param WP_REST_Request<array<string, mixed>> $request
	 */
	public static function from_request( ?WP_Post $existing, array $fields, WP_REST_Request $request ): self {
		$post  = self::apply_fields( $existing, $fields );
		$meta  = $request['meta'];
		$media = $request['featured_media'];
		$terms = [];

		foreach ( get_object_taxonomies( $post->post_type, 'objects' ) as $taxonomy ) {
			$value = $request[ is_string( $taxonomy->rest_base ) && '' !== $taxonomy->rest_base ? $taxonomy->rest_base : $taxonomy->name ];

			if ( is_array( $value ) ) {
				$terms[ $taxonomy->name ] = self::clean_terms( $value, $taxonomy->name );
			}
		}

		/**
		 * Unsaved meta.
		 *
		 * @var array<string, mixed> $meta
		 */
		$meta = is_array( $meta ) ? $meta : [];

		return new self( $post, $meta, $terms, is_numeric( $media ) ? (int) $media : null );
	}

	/**
	 * Create a snapshot from the arguments passed to `wp_insert_post()`.
	 *
	 * @param WP_Post|null         $existing Post being updated.
	 * @param array<string, mixed> $fields   Unslashed post fields.
	 * @param array<mixed>         $postarr  Unslashed `wp_insert_post()` arguments.
	 */
	public static function from_postarr( ?WP_Post $existing, array $fields, array $postarr ): self {
		$terms = [];

		if ( isset( $postarr['tax_input'] ) && is_array( $postarr['tax_input'] ) ) {
			foreach ( $postarr['tax_input'] as $taxonomy => $value ) {
				$terms[ (string) $taxonomy ] = self::clean_terms( $value, (string) $taxonomy );
			}
		}

		if ( isset( $postarr['post_category'] ) ) {
			$terms['category'] = self::clean_terms( $postarr['post_category'], 'category' );
		}

		if ( isset( $postarr['tags_input'] ) ) {
			$terms['post_tag'] ??= self::clean_terms( $postarr['tags_input'], 'post_tag' );
		}

		/**
		 * Unsaved meta.
		 *
		 * @var array<string, mixed> $meta
		 */
		$meta  = is_array( $postarr['meta_input'] ?? null ) ? $postarr['meta_input'] : [];
		$media = $postarr['_thumbnail_id'] ?? null;

		return new self(
			self::apply_fields( $existing, $fields ),
			$meta,
			$terms,
			is_numeric( $media ) ? max( 0, (int) $media ) : null,
		);
	}

	/**
	 * Get a single meta value.
	 *
	 * @param string $key Meta key.
	 */
	public function meta( string $key ): mixed {
		if ( array_key_exists( $key, $this->meta ) ) {
			return $this->meta[ $key ];
		}

		return 0 !== $this->post->ID ? get_post_meta( $this->post->ID, $key, true ) : '';
	}

	/**
	 * Get the post's terms: IDs, or names for terms that have not been created yet.
	 *
	 * @param string $taxonomy Taxonomy name.
	 * @return list<int|string>
	 */
	public function terms( string $taxonomy ): array {
		if ( isset( $this->terms[ $taxonomy ] ) ) {
			return $this->terms[ $taxonomy ];
		}

		// Core falls back to the global post when the ID is 0.
		$terms = 0 !== $this->post->ID ? get_the_terms( $this->post->ID, $taxonomy ) : [];

		return is_array( $terms ) ? array_map( fn ( WP_Term $term ) => $term->term_id, array_values( $terms ) ) : [];
	}

	/**
	 * Get the featured image ID, or 0 when there is none.
	 */
	public function featured_media(): int {
		return $this->featured_media ?? ( 0 !== $this->post->ID ? (int) get_post_thumbnail_id( $this->post->ID ) : 0 );
	}

	/**
	 * Apply unsaved fields to a copy of the post.
	 *
	 * @param WP_Post|null         $existing Post being updated.
	 * @param array<string, mixed> $fields   Unsaved post fields.
	 */
	private static function apply_fields( ?WP_Post $existing, array $fields ): WP_Post {
		return new WP_Post( (object) array_merge( $existing instanceof WP_Post ? get_object_vars( $existing ) : [ 'ID' => 0 ], $fields ) );
	}

	/**
	 * Normalize term input, dropping the empty values that admin forms submit.
	 *
	 * @param mixed  $value    A comma-separated list of names, or an array of IDs and names.
	 * @param string $taxonomy Taxonomy name.
	 * @return list<int|string>
	 */
	private static function clean_terms( mixed $value, string $taxonomy ): array {
		$is_names = is_string( $value );
		$terms    = [];

		foreach ( $is_names ? explode( ',', $value ) : (array) $value as $term ) {
			$term = is_scalar( $term ) ? trim( (string) $term ) : '';

			if ( '' === $term || ( ! $is_names && '0' === $term ) ) {
				continue;
			}

			if ( ! $is_names && ctype_digit( $term ) ) {
				$terms[] = (int) $term;
				continue;
			}

			$existing = get_term_by( 'name', $term, $taxonomy );
			$terms[]  = $existing instanceof WP_Term ? $existing->term_id : $term;
		}

		return $terms;
	}
}

<?php
/**
 * Enforce_Checklist class file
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
use stdClass;
use WP_Error;
use WP_Post;
use WP_REST_Request;

/**
 * Prevents posts from being published while a required item fails.
 *
 * REST requests are rejected. Any other save goes through with the post left
 * unpublished, because `wp_insert_post()` has no way to report a reason.
 */
final class Enforce_Checklist implements Feature {
	/**
	 * Statuses that count as published.
	 */
	private const array PUBLISHED_STATUSES = [ 'publish', 'future', 'private' ];

	/**
	 * Post type and ID of a REST save that passed and is about to be inserted.
	 *
	 * @var string|null
	 */
	private ?string $approved = null;

	/**
	 * Classic editor save that is held until its meta boxes are saved.
	 *
	 * @var array{id: int, depth: int, status: string, dates: array{post_date?: string, post_date_gmt?: string, edit_date?: bool}}|null
	 */
	private ?array $deferred = null;

	/**
	 * Constructor.
	 *
	 * @param Checklist_Registry $registry Registered items.
	 */
	public function __construct( private readonly Checklist_Registry $registry ) {}

	/**
	 * Boot the feature.
	 */
	public function boot(): void {
		add_action( 'rest_api_init', $this->register_rest_filters( ... ) );
		add_filter( 'wp_insert_post_data', $this->filter_insert_data( ... ), 99, 2 );
		add_action( 'wp_after_insert_post', $this->finish_deferred( ... ), 99 );
		add_action( 'admin_notices', $this->render_notice( ... ) );
	}

	/**
	 * Check REST saves for every post type.
	 */
	private function register_rest_filters(): void {
		foreach ( get_post_types( [ 'show_in_rest' => true ] ) as $post_type ) {
			add_filter( "rest_pre_insert_{$post_type}", $this->filter_rest_insert( ... ), 99, 2 );
		}
	}

	/**
	 * Reject a REST request that would publish a failing post.
	 *
	 * @param stdClass|WP_Error $prepared Post prepared for the database.
	 * @param WP_REST_Request   $request  Request.
	 *
	 * @phpstan-param WP_REST_Request<array<string, mixed>> $request
	 */
	private function filter_rest_insert( $prepared, $request ): stdClass|WP_Error {
		if ( $prepared instanceof WP_Error || str_ends_with( $request->get_route(), '/autosaves' ) ) {
			return $prepared;
		}

		/**
		 * Unsaved post fields.
		 *
		 * @var array<string, mixed> $fields
		 */
		$fields   = get_object_vars( $prepared );
		$existing = is_numeric( $fields['ID'] ?? null ) ? get_post( (int) $fields['ID'] ) : null;
		$snapshot = Post_Snapshot::from_request( $existing, $fields, $request );

		if ( ! $this->should_check( $existing, $snapshot->post ) ) {
			return $prepared;
		}

		$blocking = $this->registry->get_blocking( $snapshot );

		if ( [] !== $blocking ) {
			return new WP_Error(
				'publication_checklist_failed',
				self::get_message( $blocking ),
				[
					'status' => 400,
					'items'  => array_map( fn ( Checklist_Result $result ): array => $result->to_array(), $blocking ),
				]
			);
		}

		// The REST API saves meta and terms after the insert, so checking again there would see old values.
		$this->approved = self::approval_key( $snapshot->post );

		return $prepared;
	}

	/**
	 * Keep a failing post unpublished.
	 *
	 * @param array<string, mixed> $data    Slashed post data.
	 * @param array<mixed>         $postarr Slashed `wp_insert_post()` arguments.
	 * @return array<string, mixed>
	 */
	private function filter_insert_data( $data, $postarr ): array {
		$id       = is_numeric( $postarr['ID'] ?? null ) ? (int) $postarr['ID'] : 0;
		$existing = 0 !== $id ? get_post( $id ) : null;

		/**
		 * Unslashed post fields.
		 *
		 * @var array<string, mixed> $fields
		 */
		$fields   = wp_unslash( $data );
		$snapshot = Post_Snapshot::from_postarr( $existing, [
			...$fields,
			'ID' => $id,
		], (array) wp_unslash( $postarr ) );

		if ( self::approval_key( $snapshot->post ) === $this->approved ) {
			$this->approved = null;
			return $data;
		}

		if ( null !== $this->deferred && $id === $this->deferred['id'] ) {
			++$this->deferred['depth'];
			return $data;
		}

		if ( ! $this->should_check( $existing, $snapshot->post ) ) {
			return $data;
		}

		if ( $this->is_classic_save( $id ) ) {
			return $this->defer( $snapshot->post, $data, $postarr, $existing );
		}

		$blocking = $this->registry->get_blocking( $snapshot );

		if ( [] === $blocking ) {
			return $data;
		}

		// Quick Edit shows any response other than a table row as an inline error.
		if ( doing_action( 'wp_ajax_inline-save' ) ) {
			wp_die( esc_html( self::get_message( $blocking ) ) );
		}

		$this->queue_notice( $snapshot->post, $blocking );

		return $this->hold( $data, $postarr, $existing );
	}

	/**
	 * Change the post data to leave the post unpublished.
	 *
	 * @param array<string, mixed> $data     Slashed post data.
	 * @param array<mixed>         $postarr  Slashed `wp_insert_post()` arguments.
	 * @param WP_Post|null         $existing Post being updated.
	 * @return array<string, mixed>
	 */
	private function hold( array $data, array $postarr, ?WP_Post $existing ): array {
		$has_chosen_date = 'future' === $data['post_status']
			|| (bool) ( $postarr['edit_date'] ?? false )
			|| ( $existing instanceof WP_Post && '0000-00-00 00:00:00' !== $existing->post_date_gmt );

		// An unset GMT date is what tells WordPress to use the current time once the post is published.
		if ( ! $has_chosen_date ) {
			$data['post_date_gmt'] = '0000-00-00 00:00:00';
		}

		$data['post_status'] = match ( $existing?->post_status ) {
			'pending', 'private' => $existing->post_status,
			default => 'draft',
		};

		return $data;
	}

	/**
	 * Whether the classic editor form is being saved.
	 *
	 * @param int $id Post being saved.
	 */
	private function is_classic_save( int $id ): bool {
		$submitted = $_POST['post_ID'] ?? null; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Core checks the nonce before saving.

		return did_action( 'admin_action_editpost' ) > 0 && is_numeric( $submitted ) && (int) $submitted === $id;
	}

	/**
	 * Hold a classic editor save until its meta boxes are saved.
	 *
	 * Meta boxes save on `save_post`, after the status is stored. Publishing in
	 * a second step lets checks read what the author just entered.
	 *
	 * @param WP_Post              $post     Post as it would be saved.
	 * @param array<string, mixed> $data     Slashed post data.
	 * @param array<mixed>         $postarr  Slashed `wp_insert_post()` arguments.
	 * @param WP_Post|null         $existing Post being updated.
	 * @return array<string, mixed>
	 */
	private function defer( WP_Post $post, array $data, array $postarr, ?WP_Post $existing ): array {
		$held  = $this->hold( $data, $postarr, $existing );
		$dates = '0000-00-00 00:00:00' === $held['post_date_gmt'] ? [] : [
			'post_date'     => $post->post_date,
			'post_date_gmt' => $post->post_date_gmt,
			'edit_date'     => true,
		];

		$this->deferred = [
			'id'     => $post->ID,
			'depth'  => 1,
			'status' => $post->post_status,
			'dates'  => $dates,
		];

		return $held;
	}

	/**
	 * Publish a held post if it passes now that its meta boxes are saved.
	 *
	 * @param int $id Post ID.
	 */
	private function finish_deferred( int $id ): void {
		if ( null === $this->deferred || $id !== $this->deferred['id'] ) {
			return;
		}

		// Meta boxes can update the post again while it saves, so wait for the outermost save.
		if ( --$this->deferred['depth'] > 0 ) {
			return;
		}

		[ 'status' => $status, 'dates' => $dates ] = $this->deferred;

		$this->deferred = null;
		$snapshot       = Post_Snapshot::from_postarr( get_post( $id ), [ 'post_status' => $status ], [] );
		$blocking       = $this->registry->get_blocking( $snapshot );

		if ( [] !== $blocking ) {
			$this->queue_notice( $snapshot->post, $blocking );
			return;
		}

		$this->approved = self::approval_key( $snapshot->post );

		wp_update_post(
			[
				'ID'          => $id,
				'post_status' => $status,
				...$dates,
			]
		);
	}

	/**
	 * Whether a save has to pass the checklist.
	 *
	 * Posts that are already live can always be updated. Scheduled posts are
	 * checked on every save, since cron publishes them without another check.
	 *
	 * @param WP_Post|null $existing Post being updated.
	 * @param WP_Post      $post     Post as it would be saved.
	 */
	private function should_check( ?WP_Post $existing, WP_Post $post ): bool {
		$old_status = $existing?->post_status;

		if (
			! in_array( $post->post_status, self::PUBLISHED_STATUSES, true )
			|| ! $this->registry->has_items( $post->post_type )
			|| 'publish' === $old_status
			|| ( 'private' === $old_status && 'private' === $post->post_status )
		) {
			return false;
		}

		return self::is_enforced( $post );
	}

	/**
	 * Whether the checklist is enforced in the current context.
	 *
	 * @param WP_Post $post Post as it would be saved.
	 */
	public static function is_enforced( WP_Post $post ): bool {
		$enforce = ! wp_doing_cron()
			&& ( ! defined( 'WP_CLI' ) || ! WP_CLI )
			&& ( ! defined( 'WP_IMPORTING' ) || ! WP_IMPORTING )
			&& ! current_user_can( 'bypass_publication_checklist', $post->ID );

		/**
		 * Filters whether the checklist is enforced for a save that would publish a post.
		 *
		 * @param bool    $enforce Whether to enforce. Defaults to false for WP-CLI, cron, imports, and
		 *                         users with the `bypass_publication_checklist` capability.
		 * @param WP_Post $post    Post as it would be saved.
		 */
		return (bool) apply_filters( 'wp_publication_checklist_enforce', $enforce, $post );
	}

	/**
	 * Store a notice for the current user's next admin page.
	 *
	 * @param WP_Post            $post     Post that was not published.
	 * @param Checklist_Result[] $blocking Failing required items.
	 */
	private function queue_notice( WP_Post $post, array $blocking ): void {
		if ( 0 === get_current_user_id() ) {
			return;
		}

		$notices   = $this->get_notices();
		$notices[] = sprintf(
			/* translators: 1: post title, 2: list of checklist items */
			Messages::get( 'not_published', __( '“%1$s” was not published. These checklist items need to pass first: %2$s', 'wp-publication-checklist' ) ),
			'' !== $post->post_title ? $post->post_title : __( '(no title)', 'wp-publication-checklist' ),
			self::list_labels( $blocking ),
		);

		set_transient( self::notice_key(), $notices, HOUR_IN_SECONDS );
	}

	/**
	 * Show the stored notices.
	 */
	private function render_notice(): void {
		// The block editor hides admin notices, so keep them for the next page.
		if ( get_current_screen()?->is_block_editor() ) {
			return;
		}

		$notices = $this->get_notices();

		if ( [] === $notices ) {
			return;
		}

		delete_transient( self::notice_key() );

		foreach ( $notices as $notice ) {
			wp_admin_notice( esc_html( $notice ), [ 'type' => 'error' ] );
		}
	}

	/**
	 * Get the current user's stored notices.
	 *
	 * @return string[]
	 */
	private function get_notices(): array {
		$notices = get_transient( self::notice_key() );

		return is_array( $notices ) ? array_filter( $notices, is_string( ... ) ) : [];
	}

	/**
	 * Transient key for the current user's notices.
	 */
	private static function notice_key(): string {
		return 'wp_publication_checklist_' . get_current_user_id();
	}

	/**
	 * Key that ties a REST approval to the insert that follows it.
	 *
	 * @param WP_Post $post Post being saved.
	 */
	private static function approval_key( WP_Post $post ): string {
		return "{$post->post_type}:{$post->ID}";
	}

	/**
	 * Explain why a post cannot be published.
	 *
	 * @param Checklist_Result[] $blocking Failing required items.
	 */
	private static function get_message( array $blocking ): string {
		return sprintf(
			/* translators: %s: list of checklist items */
			Messages::get( 'blocked', __( 'This post cannot be published until these checklist items pass: %s', 'wp-publication-checklist' ) ),
			self::list_labels( $blocking ),
		);
	}

	/**
	 * Join the labels of the given results.
	 *
	 * @param Checklist_Result[] $results Results.
	 */
	private static function list_labels( array $results ): string {
		return implode( ', ', array_map( fn ( Checklist_Result $result ): string => $result->item->label, $results ) );
	}
}

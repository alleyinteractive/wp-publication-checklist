<?php
/**
 * WP Publication Checklist Tests: Publication Checklist
 *
 * @package wp-publication-checklist
 */

declare(strict_types=1);

namespace Alley\WP\WP_Publication_Checklist\Tests\Feature;

use Alley\WP\WP_Publication_Checklist\Post_Snapshot;
use Alley\WP\WP_Publication_Checklist\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use WP_Error;

use function Alley\WP\WP_Publication_Checklist\register_checklist_item;
use function Alley\WP\WP_Publication_Checklist\unregister_checklist_item;

/**
 * Tests that failing required items prevent publication.
 */
class PublicationChecklistTest extends TestCase {
	/**
	 * Register a required and an optional item.
	 */
	protected function setUp(): void {
		parent::setUp();

		register_post_meta(
			'post',
			'source',
			[
				'type'         => 'string',
				'single'       => true,
				'show_in_rest' => true,
			]
		);

		register_checklist_item(
			id: 'test/source',
			label: 'Has a source',
			callback: fn ( Post_Snapshot $snapshot ): true|\WP_Error => '' !== $snapshot->meta( 'source' ) ? true : new WP_Error( 'missing', 'Add a source.' ),
		);
		register_checklist_item(
			id: 'test/excerpt',
			label: 'Has an excerpt',
			callback: fn ( Post_Snapshot $snapshot ): bool => '' !== $snapshot->post->post_excerpt,
			required: false,
		);

		$this->acting_as( 'administrator' );
	}

	/**
	 * Remove the items.
	 */
	protected function tearDown(): void {
		unregister_checklist_item( 'test/source' );
		unregister_checklist_item( 'test/excerpt' );

		parent::tearDown();
	}

	/**
	 * Statuses that publish a post.
	 *
	 * @return array<string, array{array<string, string>}>
	 */
	public static function publishing_requests(): array {
		return [
			'publish' => [ [ 'status' => 'publish' ] ],
			'private' => [ [ 'status' => 'private' ] ],
			'future'  => [
				[
					'status' => 'future',
					'date'   => '2099-01-01T00:00:00',
				],
			],
		];
	}

	/**
	 * Failing posts are rejected.
	 *
	 * @param array<string, string> $data Request data.
	 */
	#[DataProvider( 'publishing_requests' )]
	public function test_rest_rejects_failing_post( array $data ): void {
		$id = self::factory()->post->create( [ 'post_status' => 'draft' ] );

		$this->post_json( rest_url( "wp/v2/posts/{$id}" ), $data )
			->assertStatus( 400 )
			->assertJsonPath( 'code', 'publication_checklist_failed' )
			->assertJsonPath( 'data.items.0.id', 'test/source' );

		$this->assertSame( 'draft', get_post_status( $id ) );
	}

	/**
	 * Meta in the same request counts, for both new and existing posts.
	 */
	public function test_rest_publishes_with_unsaved_meta(): void {
		$data = [
			'title'  => 'Example',
			'status' => 'publish',
			'meta'   => [ 'source' => 'AP' ],
		];
		$id   = self::factory()->post->create( [ 'post_status' => 'draft' ] );

		$this->post_json( rest_url( "wp/v2/posts/{$id}" ), $data )->assertOk()->assertJsonPath( 'status', 'publish' );
		$this->post_json( rest_url( 'wp/v2/posts' ), $data )->assertCreated()->assertJsonPath( 'status', 'publish' );
		$this->assertSame( 'publish', get_post_status( $id ) );
	}

	/**
	 * Drafts and live posts can be saved while failing.
	 */
	public function test_rest_allows_drafts_and_live_posts(): void {
		$draft = self::factory()->post->create( [ 'post_status' => 'draft' ] );
		$live  = $this->create_unchecked( [ 'post_status' => 'publish' ] );

		$this->post_json( rest_url( "wp/v2/posts/{$draft}" ), [ 'title' => 'New' ] )->assertOk();
		$this->post_json( rest_url( "wp/v2/posts/{$live}" ), [ 'title' => 'New' ] )->assertOk();
		$this->assertSame( 'publish', get_post_status( $live ) );
	}

	/**
	 * Scheduled posts cannot be saved in a failing state, since cron would publish them.
	 */
	public function test_rest_checks_scheduled_posts_on_every_save(): void {
		$id = $this->create_unchecked(
			[
				'post_status' => 'future',
				'post_date'   => '2099-01-01 00:00:00',
			]
		);

		$this->post_json( rest_url( "wp/v2/posts/{$id}" ), [ 'title' => 'New' ] )->assertStatus( 400 );
		$this->post_json( rest_url( "wp/v2/posts/{$id}" ), [ 'status' => 'draft' ] )->assertOk();
	}

	/**
	 * Other post types are not affected.
	 */
	public function test_items_only_apply_to_their_post_types(): void {
		$id = self::factory()->page->create( [ 'post_status' => 'draft' ] );

		$this->post_json( rest_url( "wp/v2/pages/{$id}" ), [ 'status' => 'publish' ] )->assertOk();
	}

	/**
	 * Saves outside of REST go through with the post left unpublished.
	 */
	public function test_other_saves_stay_unpublished(): void {
		$new     = wp_insert_post(
			[
				'post_title'  => 'New',
				'post_status' => 'publish',
			]
		);
		$pending = self::factory()->post->create( [ 'post_status' => 'pending' ] );
		wp_update_post(
			[
				'ID'          => $pending,
				'post_title'  => 'Edited',
				'post_status' => 'publish',
			]
		);

		$this->assertSame( 'draft', get_post_status( $new ) );
		$this->assertSame( '0000-00-00 00:00:00', get_post( $new )?->post_date_gmt );
		$this->assertSame( 'pending', get_post_status( $pending ) );
		$this->assertSame( 'Edited', get_post( $pending )?->post_title );
		$this->assertCount( 2, (array) get_transient( 'wp_publication_checklist_' . get_current_user_id() ) );
	}

	/**
	 * Meta passed to wp_insert_post() counts.
	 */
	public function test_other_saves_publish_when_passing(): void {
		$id = wp_insert_post(
			[
				'post_title'  => 'New',
				'post_status' => 'publish',
				'meta_input'  => [ 'source' => 'AP' ],
			]
		);

		$this->assertSame( 'publish', get_post_status( $id ) );
	}

	/**
	 * Unsaved terms and featured images are visible to checks.
	 */
	public function test_snapshot_reads_unsaved_terms_and_media(): void {
		$snapshot = Post_Snapshot::from_postarr(
			null,
			[ 'post_type' => 'post' ],
			[
				'post_category' => [ '0', '5' ],
				'tax_input'     => [ 'post_tag' => 'news, 12' ],
				'_thumbnail_id' => '-1',
			]
		);

		$this->assertSame( [ 5 ], $snapshot->terms( 'category' ) );
		$this->assertSame( [ 'news', 12 ], $snapshot->terms( 'post_tag' ) );
		$this->assertSame( 0, $snapshot->featured_media() );
	}

	/**
	 * A new post does not pick up data from the global post.
	 */
	public function test_snapshot_of_new_post_ignores_global_post(): void {
		$post = self::factory()->post->with_thumbnail()->create_and_get( [ 'post_status' => 'draft' ] );
		wp_set_post_terms( $post->ID, [ 'news' ] );
		$GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		$snapshot = Post_Snapshot::from_postarr( null, [ 'post_type' => 'post' ], [] );

		$this->assertSame( '', $snapshot->meta( 'source' ) );
		$this->assertSame( [], $snapshot->terms( 'post_tag' ) );
		$this->assertSame( 0, $snapshot->featured_media() );
	}

	/**
	 * The editor can check unsaved changes.
	 */
	public function test_check_endpoint(): void {
		$id  = self::factory()->post->create( [
			'post_status'  => 'draft',
			'post_excerpt' => '',
		] );
		$url = rest_url( "wp-publication-checklist/v1/posts/{$id}/check" );

		$this->post_json( $url, [ 'excerpt' => 'Unsaved' ] )
			->assertOk()
			->assertJsonPath( 'enforced', true )
			->assertJsonPath( 'items.0.passed', false )
			->assertJsonPath( 'items.0.message', 'Add a source.' )
			->assertJsonPath( 'items.1.passed', true )
			->assertJsonPath( 'items.1.required', false );

		add_filter( 'wp_publication_checklist_enforce', '__return_false' );
		$this->post_json( $url )->assertOk()->assertJsonPath( 'enforced', false );

		$this->acting_as( 'subscriber' );
		$this->post_json( $url )->assertForbidden();
	}

	/**
	 * Create a post without the checklist.
	 *
	 * @param array<string, string> $args Post arguments.
	 */
	private function create_unchecked( array $args ): int {
		add_filter( 'wp_publication_checklist_enforce', '__return_false' );
		$id = self::factory()->post->create( $args );
		remove_filter( 'wp_publication_checklist_enforce', '__return_false' );

		$this->assertSame( $args['post_status'], get_post_status( $id ) );

		return $id;
	}
}

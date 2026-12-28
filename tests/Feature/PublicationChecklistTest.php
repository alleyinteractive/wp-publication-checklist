<?php

/**
 * WP Publication Checklist Tests: Publication Checklist
 */

declare(strict_types=1);

namespace Alley\WP\PublicationChecklist\Tests\Feature;

use Alley\WP\PublicationChecklist\PostSnapshot;
use Alley\WP\PublicationChecklist\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use WP_Error;

use function Alley\WP\PublicationChecklist\register_checklist_item;
use function Alley\WP\PublicationChecklist\unregister_checklist_item;

/**
 * Tests that failing required items prevent publication.
 */
class PublicationChecklistTest extends TestCase
{
    /**
     * Register a required and an optional item.
     */
    protected function setUp(): void
    {
        parent::setUp();

        register_post_meta(
            'post',
            'source',
            [
                'type' => 'string',
                'single' => true,
                'show_in_rest' => true,
            ]
        );

        register_checklist_item(
            id: 'test/source',
            label: 'Has a source',
            callback: fn (PostSnapshot $snapshot): true|\WP_Error => $snapshot->meta('source') !== '' ? true : new WP_Error('missing', 'Add a source.'),
        );
        register_checklist_item(
            id: 'test/excerpt',
            label: 'Has an excerpt',
            callback: fn (PostSnapshot $snapshot): bool => $snapshot->post->post_excerpt !== '',
            required: false,
        );

        $this->acting_as('administrator');
    }

    /**
     * Remove the items.
     */
    protected function tearDown(): void
    {
        unregister_checklist_item('test/source');
        unregister_checklist_item('test/excerpt');

        parent::tearDown();
    }

    /**
     * Statuses that publish a post.
     *
     * @return array<string, array{array<string, string>}>
     */
    public static function publishingRequests(): array
    {
        return [
            'publish' => [['status' => 'publish']],
            'private' => [['status' => 'private']],
            'future' => [
                [
                    'status' => 'future',
                    'date' => '2099-01-01T00:00:00',
                ],
            ],
        ];
    }

    /**
     * The capability lets a user publish a failing post, and administrators do not have it by default.
     */
    public function test_capability_bypasses_checklist(): void
    {
        $id = self::factory()->post->create(['post_status' => 'draft']);
        $url = rest_url("wp/v2/posts/{$id}");
        $check = rest_url("wp-publication-checklist/v1/posts/{$id}/check");

        $this->post_json($url, ['status' => 'publish'])->assertStatus(400);

        wp_get_current_user()->add_cap('bypass_publication_checklist');

        $this->post_json($check)->assertOk()->assertJsonPath('enforced', false)->assertJsonPath('items.0.passed', false);
        $this->post_json($url, ['status' => 'publish'])->assertOk()->assertJsonPath('status', 'publish');
    }

    /**
     * The editor can check unsaved changes.
     */
    public function test_check_endpoint(): void
    {
        $id = self::factory()->post->create([
            'post_status' => 'draft',
            'post_excerpt' => '',
        ]);
        $url = rest_url("wp-publication-checklist/v1/posts/{$id}/check");

        $this->post_json($url, ['excerpt' => 'Unsaved'])
            ->assertOk()
            ->assertJsonPath('enforced', true)
            ->assertJsonPath('items.0.passed', false)
            ->assertJsonPath('items.0.message', 'Add a source.')
            ->assertJsonPath('items.1.passed', true)
            ->assertJsonPath('items.1.required', false);

        add_filter('wp_publication_checklist_enforce', '__return_false');
        $this->post_json($url)->assertOk()->assertJsonPath('enforced', false);

        $this->acting_as('subscriber');
        $this->post_json($url)->assertForbidden();
    }

    /**
     * The classic editor sends form fields with term names.
     */
    public function test_check_endpoint_with_classic_form(): void
    {
        $id = self::factory()->post->create(['post_status' => 'draft']);

        register_checklist_item(
            id: 'test/tag',
            label: 'Has a tag',
            callback: fn (PostSnapshot $snapshot): bool => ['Unsaved'] === $snapshot->terms('post_tag'),
        );

        $this->post_json(
            rest_url("wp-publication-checklist/v1/posts/{$id}/check"),
            ['tax_input' => ['post_tag' => 'Unsaved']],
        )->assertOk()->assertJsonPath('items.2.passed', true);

        unregister_checklist_item('test/tag');
    }

    /**
     * Meta boxes save after the post, and their values count when publishing.
     */
    public function test_classic_save_checks_meta_box_values(): void
    {
        $published = 0;
        $id = self::factory()->post->create(['post_status' => 'draft']);
        $count = function () use (&$published): void {
            $published++;
        };
        $saveBox = function (int $postId): void {
            update_post_meta($postId, 'source', $_POST['source']);
        };
        add_action('draft_to_publish', $count);
        add_action('save_post', $saveBox);

        $this->submitClassicForm($id, '');
        $this->assertSame('draft', get_post_status($id));
        $this->assertSame(0, $published);

        $this->submitClassicForm($id, 'AP');
        $this->assertSame('publish', get_post_status($id));
        $this->assertSame(1, $published);

        remove_action('draft_to_publish', $count);
        remove_action('save_post', $saveBox);
    }

    /**
     * A chosen date survives the two-step save.
     */
    public function test_classic_save_keeps_scheduled_date(): void
    {
        $id = self::factory()->post->create(['post_status' => 'draft']);
        update_post_meta($id, 'source', 'AP');

        $this->submitClassicForm(
            $id,
            'AP',
            [
                'post_date' => '2099-01-01 10:00:00',
                'post_date_gmt' => '2099-01-01 10:00:00',
                'edit_date' => true,
            ]
        );

        $this->assertSame('future', get_post_status($id));
        $this->assertSame('2099-01-01 10:00:00', get_post($id)?->post_date);
        $this->assertNotFalse(wp_next_scheduled('publish_future_post', [$id]));
    }

    /**
     * Items can be registered on the plugin's own hook.
     */
    public function test_init_hook_fires(): void
    {
        $this->assertSame(1, did_action('wp_publication_checklist_init'));
    }

    /**
     * Other post types are not affected.
     */
    public function test_items_only_apply_to_their_post_types(): void
    {
        $id = self::factory()->page->create(['post_status' => 'draft']);

        $this->post_json(rest_url("wp/v2/pages/{$id}"), ['status' => 'publish'])->assertOk();
    }

    /**
     * Sites can replace the text that authors see.
     */
    public function test_messages_can_be_replaced(): void
    {
        $replace = fn (array $messages): array => [
            ...$messages,
            'blocked' => 'Fix first: %s',
            'not_published' => '%1$s needs: %2$s',
        ];
        add_filter('wp_publication_checklist_messages', $replace);

        $id = self::factory()->post->create(['post_status' => 'draft']);
        $this->post_json(rest_url("wp/v2/posts/{$id}"), ['status' => 'publish'])
            ->assertStatus(400)
            ->assertJsonPath('message', 'Fix first: Has a source');

        wp_insert_post(
            [
                'post_title' => 'New',
                'post_status' => 'publish',
            ]
        );
        $this->assertSame(['New needs: Has a source'], get_transient('wp_publication_checklist_'.get_current_user_id()));

        remove_filter('wp_publication_checklist_messages', $replace);
    }

    /**
     * Meta passed to wp_insert_post() counts.
     */
    public function test_other_saves_publish_when_passing(): void
    {
        $id = wp_insert_post(
            [
                'post_title' => 'New',
                'post_status' => 'publish',
                'meta_input' => ['source' => 'AP'],
            ]
        );

        $this->assertSame('publish', get_post_status($id));
    }

    /**
     * Saves outside of REST go through with the post left unpublished.
     */
    public function test_other_saves_stay_unpublished(): void
    {
        $new = wp_insert_post(
            [
                'post_title' => 'New',
                'post_status' => 'publish',
            ]
        );
        $pending = self::factory()->post->create(['post_status' => 'pending']);
        wp_update_post(
            [
                'ID' => $pending,
                'post_title' => 'Edited',
                'post_status' => 'publish',
            ]
        );

        $this->assertSame('draft', get_post_status($new));
        $this->assertSame('0000-00-00 00:00:00', get_post($new)?->post_date_gmt);
        $this->assertSame('pending', get_post_status($pending));
        $this->assertSame('Edited', get_post($pending)?->post_title);
        $this->assertCount(2, (array) get_transient('wp_publication_checklist_'.get_current_user_id()));
    }

    /**
     * Drafts and live posts can be saved while failing.
     */
    public function test_rest_allows_drafts_and_live_posts(): void
    {
        $draft = self::factory()->post->create(['post_status' => 'draft']);
        $live = $this->createUnchecked(['post_status' => 'publish']);

        $this->post_json(rest_url("wp/v2/posts/{$draft}"), ['title' => 'New'])->assertOk();
        $this->post_json(rest_url("wp/v2/posts/{$live}"), ['title' => 'New'])->assertOk();
        $this->assertSame('publish', get_post_status($live));
    }

    /**
     * Scheduled posts cannot be saved in a failing state, since cron would publish them.
     */
    public function test_rest_checks_scheduled_posts_on_every_save(): void
    {
        $id = $this->createUnchecked(
            [
                'post_status' => 'future',
                'post_date' => '2099-01-01 00:00:00',
            ]
        );

        $this->post_json(rest_url("wp/v2/posts/{$id}"), ['title' => 'New'])->assertStatus(400);
        $this->post_json(rest_url("wp/v2/posts/{$id}"), ['status' => 'draft'])->assertOk();
    }

    /**
     * Meta in the same request counts, for both new and existing posts.
     */
    public function test_rest_publishes_with_unsaved_meta(): void
    {
        $data = [
            'title' => 'Example',
            'status' => 'publish',
            'meta' => ['source' => 'AP'],
        ];
        $id = self::factory()->post->create(['post_status' => 'draft']);

        $this->post_json(rest_url("wp/v2/posts/{$id}"), $data)->assertOk()->assertJsonPath('status', 'publish');
        $this->post_json(rest_url('wp/v2/posts'), $data)->assertCreated()->assertJsonPath('status', 'publish');
        $this->assertSame('publish', get_post_status($id));
    }

    /**
     * Failing posts are rejected.
     *
     * @param  array<string, string>  $data  Request data.
     */
    #[DataProvider('publishingRequests')]
    public function test_rest_rejects_failing_post(array $data): void
    {
        $id = self::factory()->post->create(['post_status' => 'draft']);

        $this->post_json(rest_url("wp/v2/posts/{$id}"), $data)
            ->assertStatus(400)
            ->assertJsonPath('code', 'publication_checklist_failed')
            ->assertJsonPath('data.items.0.id', 'test/source');

        $this->assertSame('draft', get_post_status($id));
    }

    /**
     * A new post does not pick up data from the global post.
     */
    public function test_snapshot_of_new_post_ignores_global_post(): void
    {
        $post = self::factory()->post->with_thumbnail()->create_and_get(['post_status' => 'draft']);
        wp_set_post_terms($post->ID, ['news']);
        $GLOBALS['post'] = $post;

        $snapshot = PostSnapshot::fromPostarr(null, ['post_type' => 'post'], []);

        $this->assertSame('', $snapshot->meta('source'));
        $this->assertSame([], $snapshot->terms('post_tag'));
        $this->assertSame(0, $snapshot->featuredMedia());
    }

    /**
     * Unsaved terms and featured images are visible to checks.
     */
    public function test_snapshot_reads_unsaved_terms_and_media(): void
    {
        $tag = self::factory()->tag->create(['name' => 'News']);
        $snapshot = PostSnapshot::fromPostarr(
            null,
            ['post_type' => 'post'],
            [
                'post_category' => ['0', '5'],
                'tax_input' => ['post_tag' => 'News, Unsaved'],
                '_thumbnail_id' => '-1',
            ]
        );

        $this->assertSame([5], $snapshot->terms('category'));
        $this->assertSame([$tag, 'Unsaved'], $snapshot->terms('post_tag'));
        $this->assertSame(0, $snapshot->featuredMedia());
    }

    /**
     * Create a post without the checklist.
     *
     * @param  array<string, string>  $args  Post arguments.
     */
    private function createUnchecked(array $args): int
    {
        add_filter('wp_publication_checklist_enforce', '__return_false');
        $id = self::factory()->post->create($args);
        remove_filter('wp_publication_checklist_enforce', '__return_false');

        $this->assertSame($args['post_status'], get_post_status($id));

        return $id;
    }

    /**
     * Save a post the way the classic editor form does.
     *
     * @param  int  $id  Post ID.
     * @param  string  $source  Value of a custom meta box.
     * @param  array<string, mixed>  $args  More post arguments.
     */
    private function submitClassicForm(int $id, string $source, array $args = []): void
    {
        do_action('admin_action_editpost');
        $_POST = [
            'post_ID' => (string) $id,
            'source' => $source,
        ];

        wp_update_post(
            [
                'ID' => $id,
                'post_status' => 'publish',
                ...$args,
            ]
        );

        $_POST = [];
    }
}

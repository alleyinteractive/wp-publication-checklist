<?php

/**
 * WP Publication Checklist Tests: Publication Checklist
 */

declare(strict_types=1);

namespace Alley\WP\PublicationChecklist\Tests\Feature;

use Alley\WP\PublicationChecklist\PostSnapshot;
use Alley\WP\PublicationChecklist\Tests\TestCase;
use WP_Error;

use function Alley\WP\PublicationChecklist\register_checklist_item;
use function Alley\WP\PublicationChecklist\unregister_checklist_item;

/**
 * Tests registering items and reading unsaved changes.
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
     * Items can be registered on the plugin's own hook.
     */
    public function test_init_hook_fires(): void
    {
        $this->assertSame(1, did_action('wp_publication_checklist_init'));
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
}

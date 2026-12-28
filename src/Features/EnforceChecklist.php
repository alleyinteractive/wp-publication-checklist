<?php

/**
 * EnforceChecklist class file
 */

declare(strict_types=1);

namespace Alley\WP\PublicationChecklist\Features;

use Alley\WP\PublicationChecklist\ChecklistRegistry;
use Alley\WP\PublicationChecklist\ChecklistResult;
use Alley\WP\PublicationChecklist\Feature;
use Alley\WP\PublicationChecklist\Messages;
use Alley\WP\PublicationChecklist\PostSnapshot;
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
final class EnforceChecklist implements Feature
{
    /**
     * Statuses that count as published.
     */
    private const array PUBLISHED_STATUSES = ['publish', 'future', 'private'];

    /**
     * Post type and ID of a REST save that passed and is about to be inserted.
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
     * @param  ChecklistRegistry  $registry  Registered items.
     */
    public function __construct(private readonly ChecklistRegistry $registry) {}

    /**
     * Whether the checklist is enforced in the current context.
     *
     * @param  WP_Post  $post  Post as it would be saved.
     */
    public static function isEnforced(WP_Post $post): bool
    {
        $enforce = ! wp_doing_cron()
            && (! defined('WP_CLI') || ! WP_CLI)
            && (! defined('WP_IMPORTING') || ! WP_IMPORTING)
            && ! current_user_can('bypass_publication_checklist', $post->ID);

        /**
         * Filters whether the checklist is enforced for a save that would publish a post.
         *
         * @param  bool  $enforce  Whether to enforce. Defaults to false for WP-CLI, cron, imports, and
         *                         users with the `bypass_publication_checklist` capability.
         * @param  WP_Post  $post  Post as it would be saved.
         */
        return (bool) apply_filters('wp_publication_checklist_enforce', $enforce, $post);
    }

    /**
     * Boot the feature.
     */
    public function boot(): void
    {
        add_action('rest_api_init', $this->registerRestFilters(...));
        add_filter('wp_insert_post_data', $this->filterInsertData(...), 99, 2);
        add_action('wp_after_insert_post', $this->finishDeferred(...), 99);
        add_action('admin_notices', $this->renderNotice(...));
    }

    /**
     * Key that ties a REST approval to the insert that follows it.
     *
     * @param  WP_Post  $post  Post being saved.
     */
    private static function approvalKey(WP_Post $post): string
    {
        return "{$post->post_type}:{$post->ID}";
    }

    /**
     * Explain why a post cannot be published.
     *
     * @param  ChecklistResult[]  $blocking  Failing required items.
     */
    private static function getMessage(array $blocking): string
    {
        return sprintf(
            /* translators: %s: list of checklist items */
            Messages::get('blocked', __('This post cannot be published until these checklist items pass: %s', 'wp-publication-checklist')),
            self::listLabels($blocking),
        );
    }

    /**
     * Join the labels of the given results.
     *
     * @param  ChecklistResult[]  $results  Results.
     */
    private static function listLabels(array $results): string
    {
        return implode(', ', array_map(fn (ChecklistResult $result): string => $result->item->label, $results));
    }

    /**
     * Transient key for the current user's notices.
     */
    private static function noticeKey(): string
    {
        return 'wp_publication_checklist_'.get_current_user_id();
    }

    /**
     * Hold a classic editor save until its meta boxes are saved.
     *
     * Meta boxes save on `save_post`, after the status is stored. Publishing in
     * a second step lets checks read what the author just entered.
     *
     * @param  WP_Post  $post  Post as it would be saved.
     * @param  array<string, mixed>  $data  Slashed post data.
     * @param  array<mixed>  $postarr  Slashed `wp_insert_post()` arguments.
     * @param  WP_Post|null  $existing  Post being updated.
     * @return array<string, mixed>
     */
    private function defer(WP_Post $post, array $data, array $postarr, ?WP_Post $existing): array
    {
        $held = $this->hold($data, $postarr, $existing);
        $dates = $held['post_date_gmt'] === '0000-00-00 00:00:00' ? [] : [
            'post_date' => $post->post_date,
            'post_date_gmt' => $post->post_date_gmt,
            'edit_date' => true,
        ];

        $this->deferred = [
            'id' => $post->ID,
            'depth' => 1,
            'status' => $post->post_status,
            'dates' => $dates,
        ];

        return $held;
    }

    /**
     * Keep a failing post unpublished.
     *
     * @param  array<string, mixed>  $data  Slashed post data.
     * @param  array<mixed>  $postarr  Slashed `wp_insert_post()` arguments.
     * @return array<string, mixed>
     */
    private function filterInsertData($data, $postarr): array
    {
        $id = is_numeric($postarr['ID'] ?? null) ? (int) $postarr['ID'] : 0;
        $existing = $id !== 0 ? get_post($id) : null;

        /**
         * Unslashed post fields.
         *
         * @var array<string, mixed> $fields
         */
        $fields = wp_unslash($data);
        $snapshot = PostSnapshot::fromPostarr($existing, [
            ...$fields,
            'ID' => $id,
        ], (array) wp_unslash($postarr));

        if (self::approvalKey($snapshot->post) === $this->approved) {
            $this->approved = null;

            return $data;
        }

        if ($this->deferred !== null && $id === $this->deferred['id']) {
            $this->deferred['depth']++;

            return $data;
        }

        if (! $this->shouldCheck($existing, $snapshot->post)) {
            return $data;
        }

        if ($this->isClassicSave($id)) {
            return $this->defer($snapshot->post, $data, $postarr, $existing);
        }

        $blocking = $this->registry->getBlocking($snapshot);

        if ($blocking === []) {
            return $data;
        }

        // Quick Edit shows any response other than a table row as an inline error.
        if (doing_action('wp_ajax_inline-save')) {
            wp_die(esc_html(self::getMessage($blocking)));
        }

        $this->queueNotice($snapshot->post, $blocking);

        return $this->hold($data, $postarr, $existing);
    }

    /**
     * Reject a REST request that would publish a failing post.
     *
     * @param  stdClass|WP_Error  $prepared  Post prepared for the database.
     * @param  WP_REST_Request  $request  Request.
     *
     * @phpstan-param WP_REST_Request<array<string, mixed>> $request
     */
    private function filterRestInsert($prepared, $request): stdClass|WP_Error
    {
        if ($prepared instanceof WP_Error || str_ends_with($request->get_route(), '/autosaves')) {
            return $prepared;
        }

        /**
         * Unsaved post fields.
         *
         * @var array<string, mixed> $fields
         */
        $fields = get_object_vars($prepared);
        $existing = is_numeric($fields['ID'] ?? null) ? get_post((int) $fields['ID']) : null;
        $snapshot = PostSnapshot::fromRequest($existing, $fields, $request);

        if (! $this->shouldCheck($existing, $snapshot->post)) {
            return $prepared;
        }

        $blocking = $this->registry->getBlocking($snapshot);

        if ($blocking !== []) {
            return new WP_Error(
                'publication_checklist_failed',
                self::getMessage($blocking),
                [
                    'status' => 400,
                    'items' => array_map(fn (ChecklistResult $result): array => $result->toArray(), $blocking),
                ]
            );
        }

        // The REST API saves meta and terms after the insert, so checking again there would see old values.
        $this->approved = self::approvalKey($snapshot->post);

        return $prepared;
    }

    /**
     * Publish a held post if it passes now that its meta boxes are saved.
     *
     * @param  int  $id  Post ID.
     */
    private function finishDeferred(int $id): void
    {
        if ($this->deferred === null || $id !== $this->deferred['id']) {
            return;
        }

        // Meta boxes can update the post again while it saves, so wait for the outermost save.
        if (--$this->deferred['depth'] > 0) {
            return;
        }

        ['status' => $status, 'dates' => $dates] = $this->deferred;

        $this->deferred = null;
        $snapshot = PostSnapshot::fromPostarr(get_post($id), ['post_status' => $status], []);
        $blocking = $this->registry->getBlocking($snapshot);

        if ($blocking !== []) {
            $this->queueNotice($snapshot->post, $blocking);

            return;
        }

        $this->approved = self::approvalKey($snapshot->post);

        wp_update_post(
            [
                'ID' => $id,
                'post_status' => $status,
                ...$dates,
            ]
        );
    }

    /**
     * Get the current user's stored notices.
     *
     * @return string[]
     */
    private function getNotices(): array
    {
        $notices = get_transient(self::noticeKey());

        return is_array($notices) ? array_filter($notices, is_string(...)) : [];
    }

    /**
     * Change the post data to leave the post unpublished.
     *
     * @param  array<string, mixed>  $data  Slashed post data.
     * @param  array<mixed>  $postarr  Slashed `wp_insert_post()` arguments.
     * @param  WP_Post|null  $existing  Post being updated.
     * @return array<string, mixed>
     */
    private function hold(array $data, array $postarr, ?WP_Post $existing): array
    {
        $hasChosenDate = $data['post_status'] === 'future'
            || (bool) ($postarr['edit_date'] ?? false)
            || ($existing instanceof WP_Post && $existing->post_date_gmt !== '0000-00-00 00:00:00');

        // An unset GMT date is what tells WordPress to use the current time once the post is published.
        if (! $hasChosenDate) {
            $data['post_date_gmt'] = '0000-00-00 00:00:00';
        }

        $data['post_status'] = match ($existing?->post_status) {
            'pending', 'private' => $existing->post_status,
            default => 'draft',
        };

        return $data;
    }

    /**
     * Whether the classic editor form is being saved.
     *
     * @param  int  $id  Post being saved.
     */
    private function isClassicSave(int $id): bool
    {
        $submitted = wp_unslash($_POST['post_ID'] ?? null); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Core checks the nonce before saving.

        return did_action('admin_action_editpost') > 0 && is_numeric($submitted) && (int) $submitted === $id;
    }

    /**
     * Store a notice for the current user's next admin page.
     *
     * @param  WP_Post  $post  Post that was not published.
     * @param  ChecklistResult[]  $blocking  Failing required items.
     */
    private function queueNotice(WP_Post $post, array $blocking): void
    {
        if (get_current_user_id() === 0) {
            return;
        }

        $notices = $this->getNotices();
        $notices[] = sprintf(
            /* translators: 1: post title, 2: list of checklist items */
            Messages::get('not_published', __('“%1$s” was not published. These checklist items need to pass first: %2$s', 'wp-publication-checklist')),
            $post->post_title !== '' ? $post->post_title : __('(no title)', 'wp-publication-checklist'),
            self::listLabels($blocking),
        );

        set_transient(self::noticeKey(), $notices, HOUR_IN_SECONDS);
    }

    /**
     * Check REST saves for every post type.
     */
    private function registerRestFilters(): void
    {
        foreach (get_post_types(['show_in_rest' => true]) as $postType) {
            add_filter("rest_pre_insert_{$postType}", $this->filterRestInsert(...), 99, 2);
        }
    }

    /**
     * Show the stored notices.
     */
    private function renderNotice(): void
    {
        // The block editor hides admin notices, so keep them for the next page.
        if (get_current_screen()?->is_block_editor()) {
            return;
        }

        $notices = $this->getNotices();

        if ($notices === []) {
            return;
        }

        delete_transient(self::noticeKey());

        foreach ($notices as $notice) {
            wp_admin_notice(esc_html($notice), ['type' => 'error']);
        }
    }

    /**
     * Whether a save has to pass the checklist.
     *
     * Posts that are already live can always be updated. Scheduled posts are
     * checked on every save, since cron publishes them without another check.
     *
     * @param  WP_Post|null  $existing  Post being updated.
     * @param  WP_Post  $post  Post as it would be saved.
     */
    private function shouldCheck(?WP_Post $existing, WP_Post $post): bool
    {
        $oldStatus = $existing?->post_status;

        if (
            ! in_array($post->post_status, self::PUBLISHED_STATUSES, true)
            || ! $this->registry->hasItems($post->post_type)
            || $oldStatus === 'publish'
            || ($oldStatus === 'private' && $post->post_status === 'private')
        ) {
            return false;
        }

        return self::isEnforced($post);
    }
}

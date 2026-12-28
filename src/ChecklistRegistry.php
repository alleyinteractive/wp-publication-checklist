<?php

/**
 * ChecklistRegistry class file
 */

declare(strict_types=1);

namespace Alley\WP\PublicationChecklist;

/**
 * Holds the registered checklist items.
 */
final class ChecklistRegistry
{
    /**
     * Shared instance.
     */
    private static ?self $instance = null;

    /**
     * Items keyed by ID.
     *
     * @var array<string, ChecklistItem>
     */
    private array $items = [];

    /**
     * Get the shared instance.
     */
    public static function instance(): self
    {
        return self::$instance ??= new self;
    }

    /**
     * Run every item that applies to the post.
     *
     * @param  PostSnapshot  $snapshot  The post as it would be saved.
     * @return ChecklistResult[]
     */
    public function evaluate(PostSnapshot $snapshot): array
    {
        $items = array_filter(
            $this->items,
            fn (ChecklistItem $item): bool => in_array($snapshot->post->post_type, $item->postTypes, true),
        );

        return array_values(array_map(fn (ChecklistItem $item): ChecklistResult => $item->evaluate($snapshot), $items));
    }

    /**
     * Get the results that prevent publication.
     *
     * @param  PostSnapshot  $snapshot  The post as it would be saved.
     * @return ChecklistResult[]
     */
    public function getBlocking(PostSnapshot $snapshot): array
    {
        return array_values(
            array_filter($this->evaluate($snapshot), fn (ChecklistResult $result): bool => $result->isBlocking())
        );
    }

    /**
     * Whether any item applies to a post type.
     *
     * @param  string  $postType  Post type.
     */
    public function hasItems(string $postType): bool
    {
        return array_any($this->items, fn (ChecklistItem $item): bool => in_array($postType, $item->postTypes, true));
    }

    /**
     * Register an item.
     *
     * @param  ChecklistItem  $item  Item to register.
     */
    public function register(ChecklistItem $item): void
    {
        $this->items[$item->id] = $item;
    }

    /**
     * Unregister an item.
     *
     * @param  string  $id  Item ID.
     */
    public function unregister(string $id): void
    {
        unset($this->items[$id]);
    }
}

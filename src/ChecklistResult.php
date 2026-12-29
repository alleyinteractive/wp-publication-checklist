<?php

/**
 * ChecklistResult class file
 */

declare(strict_types=1);

namespace Alley\WP\PublicationChecklist;

/**
 * The outcome of a checklist item for a post.
 */
final readonly class ChecklistResult
{
    /**
     * Constructor.
     *
     * @param  ChecklistItem  $item  The item that was checked.
     * @param  bool  $passed  Whether the item passed.
     * @param  string  $message  Reason for a failure.
     */
    public function __construct(
        public ChecklistItem $item,
        public bool $passed,
        public string $message = '',
    ) {}

    /**
     * Whether the result prevents publication.
     */
    public function isBlocking(): bool
    {
        return $this->item->required && ! $this->passed;
    }

    /**
     * Convert to the shape used by the editor.
     *
     * @return array{id: string, label: string, description: string, required: bool, passed: bool, message: string}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->item->id,
            'label' => $this->item->label,
            'description' => $this->item->description,
            'required' => $this->item->required,
            'passed' => $this->passed,
            'message' => $this->message,
        ];
    }
}

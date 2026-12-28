<?php

/**
 * ChecklistItem class file
 */

declare(strict_types=1);

namespace Alley\WP\PublicationChecklist;

use Closure;
use WP_Error;

/**
 * A step in the publication checklist.
 */
final readonly class ChecklistItem
{
    /**
     * Constructor.
     *
     * @param  string  $id  Unique ID.
     * @param  string  $label  Label shown to the author.
     * @param  Closure(PostSnapshot): (bool|WP_Error)  $callback  Check to run.
     * @param  string  $description  Help text.
     * @param  bool  $required  Whether a failure prevents publication.
     * @param  string[]  $postTypes  Post types the item applies to.
     */
    public function __construct(
        public string $id,
        public string $label,
        public Closure $callback,
        public string $description = '',
        public bool $required = true,
        public array $postTypes = ['post'],
    ) {}

    /**
     * Run the check.
     *
     * @param  PostSnapshot  $snapshot  The post as it would be saved.
     */
    public function evaluate(PostSnapshot $snapshot): ChecklistResult
    {
        $result = ($this->callback)($snapshot);

        return new ChecklistResult(
            item: $this,
            passed: $result === true,
            message: $result instanceof WP_Error ? $result->get_error_message() : '',
        );
    }
}

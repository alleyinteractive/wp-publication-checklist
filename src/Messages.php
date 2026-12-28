<?php

/**
 * Messages class file
 */

declare(strict_types=1);

namespace Alley\WP\PublicationChecklist;

/**
 * Replacements for the text that authors see.
 */
final class Messages
{
    /**
     * Get the replaced messages.
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        /**
         * Filters the text that authors see. Add only the messages to replace.
         *
         * @param  array<string, mixed>  $messages  Replacements keyed by message name. See the README for the names.
         */
        $messages = apply_filters('wp_publication_checklist_messages', []);

        return array_filter($messages, is_string(...));
    }

    /**
     * Get a message.
     *
     * @param  string  $key  Message name.
     * @param  string  $fallback  Translated text to use when the message is not replaced.
     */
    public static function get(string $key, string $fallback): string
    {
        return self::all()[$key] ?? $fallback;
    }
}

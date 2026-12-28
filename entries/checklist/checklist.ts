import { __, _n, sprintf } from '@wordpress/i18n';

import getMessage from './messages';
import type { ChecklistItem } from './types';

const PUBLISHED_STATUSES = ['publish', 'future', 'private'];

/**
 * Combine PHP and JavaScript items. An ID registered in both has to pass both.
 */
export function mergeItems(
  serverItems: ChecklistItem[],
  clientItems: ChecklistItem[],
): ChecklistItem[] {
  const items = new Map(serverItems.map((item) => [item.id, item]));

  clientItems.forEach((item) => {
    const existing = items.get(item.id);

    items.set(item.id, existing ? {
      ...existing,
      required: existing.required || item.required,
      passed: existing.passed && item.passed,
      message: item.passed ? existing.message : (item.message || existing.message),
    } : item);
  });

  return [...items.values()];
}

export function getBlockingItems(items: ChecklistItem[]): ChecklistItem[] {
  return items.filter(({ passed, required }) => required && !passed);
}

export function getTitle(): string {
  return getMessage('title') ?? __('Publication checklist', 'wp-publication-checklist');
}

/**
 * Describe how many required items are left.
 */
export function getSummary(remaining: number): string {
  if (remaining === 0) {
    return getMessage('ready') ?? __('All set! Nothing is holding this up.', 'wp-publication-checklist');
  }

  const singular = remaining === 1 ? getMessage('needs_attention_one') : undefined;

  return sprintf(
    singular ?? getMessage('needs_attention') ?? /* translators: %d: number of checklist items */ _n(
      '%d required item needs attention.',
      '%d required items need attention.',
      remaining,
      'wp-publication-checklist',
    ),
    remaining,
  );
}

export function getFailureMessage(blocking: ChecklistItem[]): string {
  return sprintf(
    /* translators: %s: list of checklist items */
    getMessage('blocked') ?? __('This post cannot be published until these checklist items pass: %s', 'wp-publication-checklist'),
    blocking.map(({ label }) => label).join(', '),
  );
}

/**
 * Whether a save has to pass the checklist. Mirrors `Enforce_Checklist::should_check()`.
 */
export function shouldCheck(oldStatus: string, newStatus: string): boolean {
  return PUBLISHED_STATUSES.includes(newStatus)
    && oldStatus !== 'publish'
    && !(oldStatus === 'private' && newStatus === 'private');
}

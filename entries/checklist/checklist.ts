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

/**
 * Whether a save has to pass the checklist. Mirrors `Enforce_Checklist::should_check()`.
 */
export function shouldCheck(oldStatus: string, newStatus: string): boolean {
  return PUBLISHED_STATUSES.includes(newStatus)
    && oldStatus !== 'publish'
    && !(oldStatus === 'private' && newStatus === 'private');
}

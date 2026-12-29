import type { Page } from '@playwright/test';
import { expect, test } from '@wordpress/e2e-test-utils-playwright';
import type { RequestUtils } from '@wordpress/e2e-test-utils-playwright';

export interface SavedPost {
  id: number;
  status: string;
  title: { raw: string };
  excerpt: { raw: string };
}

/**
 * Activate plugins from `tests/e2e/plugins` for the tests in the current file or `describe()`.
 */
export function usePlugins(...slugs: string[]) {
  test.beforeAll(async ({ requestUtils }) => {
    for (const slug of slugs) {
      await requestUtils.activatePlugin(slug);
    }
  });

  test.afterAll(async ({ requestUtils }) => {
    for (const slug of slugs) {
      await requestUtils.deactivatePlugin(slug);
    }
  });
}

/**
 * Create a post with any of the fields that the REST API accepts.
 */
export function createPost(requestUtils: RequestUtils, data: Record<string, unknown>) {
  return requestUtils.rest<SavedPost>({ path: '/wp/v2/posts', method: 'POST', data });
}

/**
 * Read a post as it is stored.
 */
export function getPost(requestUtils: RequestUtils, id: number) {
  return requestUtils.rest<SavedPost>({
    path: `/wp/v2/posts/${id}`,
    params: { context: 'edit' },
  });
}

/**
 * Get the ID of the post that is open in either editor.
 */
export async function getPostId(page: Page): Promise<number> {
  return Number(await page.locator('#post_ID').first().inputValue());
}

/**
 * Get a checklist item by its state and label.
 */
export function getItem(page: Page, state: 'Passed' | 'Not passed', label: string) {
  return page.getByRole('listitem').filter({ hasText: `${state}: ${label}` });
}

/**
 * Enter the title of a new post in the classic editor.
 *
 * Leaving the title starts an autosave, and WordPress ignores the Publish button until it ends.
 */
export async function enterClassicTitle(page: Page, title: string) {
  const input = page.getByRole('textbox', { name: 'Add title' });

  await input.fill(title);
  await input.blur();
  await expect(page.locator('.autosave-message')).toContainText('Draft saved');
}

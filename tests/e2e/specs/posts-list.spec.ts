import type { Page } from '@playwright/test';
import { expect, test } from '@wordpress/e2e-test-utils-playwright';

import { createPost, getPost } from '../utils';

async function openQuickEdit(page: Page, title: string) {
  const row = page.getByRole('row').filter({ hasText: title });

  await row.hover();
  await row.getByRole('button', { name: `Quick edit “${title}” inline` }).click();

  return page.locator('.inline-edit-row:visible');
}

test.describe('Posts list', () => {
  test.afterEach(async ({ requestUtils }) => {
    await requestUtils.deleteAllPosts();
  });

  test('Quick Edit shows the failing items and saves nothing', async ({ admin, page, requestUtils }) => {
    const { id } = await createPost(requestUtils, { title: 'Story', status: 'draft' });

    await admin.visitAdminPage('edit.php');
    const form = await openQuickEdit(page, 'Story');
    await form.getByRole('textbox', { name: 'Title' }).fill('Edited story');
    await form.getByRole('combobox', { name: 'Status' }).selectOption('publish');
    await form.getByRole('button', { name: 'Update' }).click();

    await expect(form.locator('.notice-error')).toHaveText('This post cannot be published until these checklist items pass: Has a summary');
    expect(await getPost(requestUtils, id)).toMatchObject({ status: 'draft', title: { raw: 'Story' } });

    await form.getByRole('combobox', { name: 'Status' }).selectOption('draft');
    await form.getByRole('button', { name: 'Update' }).click();

    await expect(form).toHaveCount(0);
    expect(await getPost(requestUtils, id)).toMatchObject({ status: 'draft', title: { raw: 'Edited story' } });
  });

  test('Quick Edit publishes a passing post', async ({ admin, page, requestUtils }) => {
    const { id } = await createPost(requestUtils, { title: 'Story', excerpt: 'A summary.', status: 'draft' });

    await admin.visitAdminPage('edit.php');
    const form = await openQuickEdit(page, 'Story');
    await form.getByRole('combobox', { name: 'Status' }).selectOption('publish');
    await form.getByRole('button', { name: 'Update' }).click();

    await expect(form).toHaveCount(0);
    expect((await getPost(requestUtils, id)).status).toBe('publish');
  });

  test('bulk edit publishes only the passing posts', async ({ admin, page, requestUtils }) => {
    const failing = await createPost(requestUtils, { title: 'Failing story', status: 'draft' });
    const passing = await createPost(requestUtils, { title: 'Passing story', excerpt: 'A summary.', status: 'draft' });

    await admin.visitAdminPage('edit.php');
    await page.getByRole('checkbox', { name: 'Select Failing story' }).check();
    await page.getByRole('checkbox', { name: 'Select Passing story' }).check();
    await page.locator('#bulk-action-selector-top').selectOption('edit');
    await page.locator('#doaction').click();
    await page.locator('#bulk-edit').getByRole('combobox', { name: 'Status' }).selectOption('publish');
    await page.locator('#bulk-edit').getByRole('button', { name: 'Update' }).click();

    await expect(page.locator('.notice-error:not(.hidden)')).toHaveText('“Failing story” was not published. These checklist items need to pass first: Has a summary');
    expect((await getPost(requestUtils, failing.id)).status).toBe('draft');
    expect((await getPost(requestUtils, passing.id)).status).toBe('publish');
  });
});

import { expect, test } from '@wordpress/e2e-test-utils-playwright';

import {
  createPost, enterClassicTitle, getPost, usePlugins,
} from '../utils';

test.describe('Customization', () => {
  test.afterEach(async ({ requestUtils }) => {
    await requestUtils.deleteAllPosts();
  });

  test.describe('Bypass capability', () => {
    usePlugins('test-bypass');

    test('publishes a failing post, and says so', async ({
      admin, editor, page, requestUtils,
    }) => {
      await admin.createNewPost({ title: 'Story' });
      await page.getByRole('button', { name: 'Publication checklist: 1 to fix' }).click();
      await expect(page.getByText('1 required item needs attention. You can publish anyway.')).toBeVisible();

      const id = await editor.publishPost();
      expect((await getPost(requestUtils, id as number)).status).toBe('publish');
    });
  });

  test.describe('Enforce filter', () => {
    usePlugins('test-enforce-filter');

    test('applies to the unsaved post', async ({
      admin, editor, page, requestUtils,
    }) => {
      const publish = page.getByRole('region', { name: 'Editor publish' });

      await admin.createNewPost({ title: 'Story' });
      await page.getByRole('region', { name: 'Editor top bar' }).getByRole('button', { name: 'Publish', exact: true }).click();
      await expect(publish.getByRole('button', { name: 'Publish', exact: true })).toBeDisabled();
      await publish.getByRole('button', { name: 'Cancel' }).click();

      await editor.canvas.getByRole('textbox', { name: 'Add title' }).fill('Wire: Story');
      const id = await editor.publishPost();
      expect((await getPost(requestUtils, id as number)).status).toBe('publish');
    });
  });

  test.describe('Messages', () => {
    usePlugins('test-messages');

    test('are replaced in the block editor', async ({ admin, page }) => {
      await admin.createNewPost({ title: 'Story' });
      await page.getByRole('button', { name: 'Before you publish: 1 to fix' }).click();

      await expect(page.getByText('Still to do: 1')).toBeVisible();
      await expect(page.getByRole('heading', { name: 'Must have' })).toBeVisible();
      await expect(page.getByRole('heading', { name: 'Nice to have' })).toBeVisible();
    });

    test('are replaced in the posts list', async ({ admin, page, requestUtils }) => {
      await createPost(requestUtils, { title: 'Story', status: 'draft' });
      await admin.visitAdminPage('edit.php');
      await page.getByRole('row').filter({ hasText: 'Story' }).hover();
      await page.getByRole('button', { name: 'Quick edit “Story” inline' }).click();

      const form = page.locator('.inline-edit-row:visible');
      await form.getByRole('combobox', { name: 'Status' }).selectOption('publish');
      await form.getByRole('button', { name: 'Update' }).click();

      await expect(form.locator('.notice-error')).toHaveText('Hold on. Missing: Has a summary');
    });

    test.describe('with the bypass capability', () => {
      usePlugins('test-bypass');

      test('are replaced in the bypass note', async ({ admin, page }) => {
        await admin.createNewPost({ title: 'Story' });
        await page.getByRole('button', { name: 'Before you publish: 1 to fix' }).click();
        await expect(page.getByText('Still to do: 1 Go ahead if you must.')).toBeVisible();
      });
    });

    test.describe('in the classic editor', () => {
      usePlugins('test-classic-editor');

      test('are replaced in the meta box and notice', async ({ admin, page }) => {
        await admin.visitAdminPage('post-new.php');
        await expect(page.getByRole('heading', { name: 'Before you publish' })).toBeVisible();

        await enterClassicTitle(page, 'Story');
        await page.locator('#publish').click();
        await expect(page.locator('.notice-error:not(.hidden)')).toHaveText('Story is on hold. Missing: Has a summary');
      });
    });
  });
});

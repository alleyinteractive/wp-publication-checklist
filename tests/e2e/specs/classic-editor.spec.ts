import type { Page } from '@playwright/test';
import { expect, test } from '@wordpress/e2e-test-utils-playwright';

import {
  createPost, enterClassicTitle, getItem, getPost, getPostId, usePlugins,
} from '../utils';

const metaBox = (page: Page) => page.locator('#wp-publication-checklist');
const publishButton = (page: Page) => page.locator('#publish');
const title = (page: Page) => page.getByRole('textbox', { name: 'Add title' });
const excerpt = (page: Page) => page.getByRole('textbox', { name: 'Excerpt' });

test.describe('Classic editor', () => {
  usePlugins('test-classic-editor');

  test.beforeEach(async ({ admin }) => {
    await admin.visitAdminPage('post-new.php');
  });

  test.afterEach(async ({ requestUtils }) => {
    await requestUtils.deleteAllPosts();
  });

  test('updates the meta box while the author edits', async ({ page }) => {
    await expect(metaBox(page).getByRole('heading', { name: 'Publication checklist' })).toBeVisible();
    await expect(metaBox(page).getByText('1 required item needs attention.')).toBeVisible();
    await expect(getItem(page, 'Not passed', 'Has a summary')).toContainText('Write an excerpt.');

    await excerpt(page).fill('A summary.');
    await expect(getItem(page, 'Passed', 'Has a summary')).toBeVisible();
    await expect(metaBox(page).getByText('All set! Nothing is holding this up.')).toBeVisible();

    await page.getByRole('combobox', { name: 'Add Tag' }).fill('news');
    await page.locator('#post_tag').getByRole('button', { name: 'Add', exact: true }).click();
    await expect(getItem(page, 'Passed', 'Has a tag')).toBeVisible();
  });

  test('updates when the featured image changes', async ({ page, requestUtils }) => {
    await requestUtils.uploadMedia('docs/images/all-set.png');

    await page.locator('#set-post-thumbnail').click();
    const dialog = page.getByRole('dialog', { name: 'Featured image' });
    await dialog.getByRole('tab', { name: 'Media Library' }).click();
    await dialog.getByRole('checkbox', { name: 'all-set' }).click();
    await dialog.getByRole('button', { name: 'Set featured image' }).click();
    await expect(getItem(page, 'Passed', 'Has a featured image')).toBeVisible();

    await page.locator('#remove-post-thumbnail').click();
    await expect(getItem(page, 'Not passed', 'Has a featured image')).toBeVisible();

    await requestUtils.deleteAllMedia();
  });

  test('saves a failing post without publishing it', async ({ page, requestUtils }) => {
    await enterClassicTitle(page, 'Story');
    await publishButton(page).click();

    await expect(page.locator('.notice-error:not(.hidden)')).toHaveText('“Story” was not published. These checklist items need to pass first: Has a summary');
    expect(await getPost(requestUtils, await getPostId(page))).toMatchObject({
      status: 'draft',
      title: { raw: 'Story' },
    });

    await excerpt(page).fill('A summary.');
    await publishButton(page).click();

    await expect(page.locator('#message')).toContainText('Post published.');
    await expect(page.locator('.notice-error:not(.hidden)')).toHaveCount(0);
    expect((await getPost(requestUtils, await getPostId(page))).status).toBe('publish');
  });

  test('updates a published post that no longer passes', async ({ admin, page, requestUtils }) => {
    const { id } = await createPost(requestUtils, { title: 'Story', excerpt: 'A summary.', status: 'publish' });

    await admin.visitAdminPage('post.php', `post=${id}&action=edit`);
    await excerpt(page).fill('');
    await publishButton(page).click();

    await expect(page.locator('#message')).toContainText('Post updated.');
    expect(await getPost(requestUtils, id)).toMatchObject({ status: 'publish', excerpt: { raw: '' } });
  });

  test('keeps the chosen date when it schedules a post', async ({ page, requestUtils }) => {
    await enterClassicTitle(page, 'Story');
    await excerpt(page).fill('A summary.');
    await page.getByRole('button', { name: 'Edit date and time' }).click();
    await page.locator('#aa').fill('2099');
    await page.locator('#timestampdiv').getByRole('link', { name: 'OK' }).click();
    await publishButton(page).click();

    await expect(page.locator('#message')).toContainText('Post scheduled');
    expect(await getPost(requestUtils, await getPostId(page))).toMatchObject({
      status: 'future',
      date: expect.stringMatching(/^2099-/),
    });
  });

  test.describe('Custom meta boxes', () => {
    usePlugins('test-meta-box');

    test('are saved before the post is checked', async ({ page, requestUtils }) => {
      await enterClassicTitle(page, 'Story');
      await excerpt(page).fill('A summary.');
      await publishButton(page).click();
      await expect(page.locator('.notice-error:not(.hidden)')).toContainText('need to pass first: Has a source');

      await page.getByRole('textbox', { name: 'Story source' }).fill('Reporter');
      await publishButton(page).click();

      await expect(page.locator('#message')).toContainText('Post published.');
      expect((await getPost(requestUtils, await getPostId(page))).status).toBe('publish');
    });
  });

  test.describe('React items', () => {
    usePlugins('test-react-item');

    test('stop the form from being submitted', async ({ page, requestUtils }) => {
      await enterClassicTitle(page, 'A headline that is too long');
      await excerpt(page).fill('A summary.');
      await publishButton(page).click();

      await expect(metaBox(page).getByRole('alert')).toContainText('Headline is 20 characters or fewer');
      await expect(page).toHaveURL(/post-new\.php/);

      await title(page).fill('Short headline');
      await expect(metaBox(page).getByRole('alert')).toHaveCount(0);
      await publishButton(page).click();

      await expect(page.locator('#message')).toContainText('Post published.');
      expect((await getPost(requestUtils, await getPostId(page))).status).toBe('publish');
    });
  });
});

import type { Page } from '@playwright/test';
import {
  Admin, Editor, expect, PageUtils, test,
} from '@wordpress/e2e-test-utils-playwright';

import {
  createPost, getItem, getPost, getPostId, usePlugins,
} from '../utils';

const topBar = (page: Page) => page.getByRole('region', { name: 'Editor top bar' });
const publishPanel = (page: Page) => page.getByRole('region', { name: 'Editor publish' });
const errorNotice = (page: Page) => page.locator('.editor-notices__dismissible .is-error');

/**
 * Turn off the "Always show pre-publish checks" preference, so Publish saves right away.
 */
async function disablePublishPanel(page: Page) {
  await page.evaluate(() => window.wp.data.dispatch('core/editor').disablePublishSidebar());
}

async function fillExcerpt(page: Page, text: string) {
  await page.getByRole('button', { name: 'Edit Excerpt' }).click();
  await page.getByRole('textbox', { name: 'Excerpt' }).fill(text);
  await page.keyboard.press('Escape');
}

test.describe('Block editor', () => {
  test.afterEach(async ({ requestUtils }) => {
    await requestUtils.deleteAllPosts();
    await requestUtils.deleteAllPages();
    await requestUtils.resetPreferences();
  });

  test('updates the toolbar icon and sidebar while the author writes', async ({ admin, editor, page }) => {
    await admin.createNewPost({ title: 'Story' });
    await topBar(page).getByRole('button', { name: 'Publication checklist: 1 to fix' }).click();

    await expect(page.getByText('1 required item needs attention.')).toBeVisible();
    await expect(getItem(page, 'Not passed', 'Has a summary')).toContainText('Write an excerpt.');
    await expect(getItem(page, 'Not passed', 'Has a tag')).toContainText('Tags help readers find the story.');

    await editor.openDocumentSettingsSidebar();
    await fillExcerpt(page, 'A summary.');

    await topBar(page).getByRole('button', { name: 'Publication checklist: ready' }).click();
    await expect(page.getByText('All set! Nothing is holding this up.')).toBeVisible();
    await expect(getItem(page, 'Passed', 'Has a summary')).toBeVisible();
  });

  test('reads the terms and featured image', async ({ admin, page, requestUtils }) => {
    const image = await requestUtils.uploadMedia('docs/images/all-set.png');
    const tag = await requestUtils.rest<{ id: number }>({ path: '/wp/v2/tags', method: 'POST', data: { name: 'News' } });
    const post = await createPost(requestUtils, {
      title: 'Story', status: 'draft', featured_media: image.id, tags: [tag.id],
    });

    await admin.editPost(post.id);
    await topBar(page).getByRole('button', { name: 'Publication checklist: 1 to fix' }).click();
    await expect(getItem(page, 'Passed', 'Has a tag')).toBeVisible();
    await expect(getItem(page, 'Passed', 'Has a featured image')).toBeVisible();

    await requestUtils.deleteAllMedia();
    await requestUtils.rest({ path: `/wp/v2/tags/${tag.id}`, method: 'DELETE', params: { force: true } });
  });

  test('disables Publish in the publish panel, and still saves drafts', async ({
    admin, editor, page, requestUtils,
  }) => {
    await admin.createNewPost({ title: 'Story' });
    await topBar(page).getByRole('button', { name: 'Publish', exact: true }).click();

    await expect(publishPanel(page).getByRole('button', { name: 'Publication checklist (0/3)' })).toBeVisible();
    await expect(getItem(page, 'Not passed', 'Has a summary')).toBeVisible();
    await expect(publishPanel(page).getByRole('button', { name: 'Publish', exact: true })).toBeDisabled();

    await publishPanel(page).getByRole('button', { name: 'Cancel' }).click();
    await editor.saveDraft();

    expect((await getPost(requestUtils, await getPostId(page))).status).toBe('draft');
  });

  test('publishes when only optional items fail', async ({
    admin, editor, page, requestUtils,
  }) => {
    await admin.createNewPost({ title: 'Story', excerpt: 'A summary.' });
    await expect(topBar(page).getByRole('button', { name: 'Publication checklist: ready' })).toBeVisible();

    const id = await editor.publishPost();

    expect((await getPost(requestUtils, id as number)).status).toBe('publish');
  });

  test('stops the save when the publish panel is turned off', async ({
    admin, editor, page, requestUtils,
  }) => {
    await admin.createNewPost({ title: 'Story' });
    await disablePublishPanel(page);
    await editor.saveDraft();
    await topBar(page).getByRole('button', { name: 'Publish', exact: true }).click();

    await expect(errorNotice(page)).toHaveCount(1);
    await expect(errorNotice(page)).toContainText('This post cannot be published until these checklist items pass: Has a summary');

    // The editor sets the status before it saves, so a later draft save must not publish.
    await editor.canvas.getByRole('textbox', { name: 'Add title' }).fill('Edited story');
    await editor.saveDraft();

    expect(await getPost(requestUtils, await getPostId(page))).toMatchObject({
      status: 'draft',
      title: { raw: 'Edited story' },
    });
  });

  test('stops the save when the checks cannot run', async ({
    admin, editor, page, requestUtils,
  }) => {
    await admin.createNewPost({ title: 'Story', excerpt: 'A summary.' });
    await disablePublishPanel(page);
    await editor.saveDraft();
    await page.route(
      (url) => decodeURIComponent(url.href).includes('/wp-publication-checklist/v1/'),
      (route) => route.abort(),
    );
    await topBar(page).getByRole('button', { name: 'Publish', exact: true }).click();

    await expect(errorNotice(page)).toHaveCount(1);
    await expect(errorNotice(page)).toContainText('The publication checklist could not be checked.');
    expect((await getPost(requestUtils, await getPostId(page))).status).toBe('draft');
  });

  test('checks scheduled posts on every save, and never published ones', async ({
    admin, editor, page, requestUtils,
  }) => {
    const save = async (status: 'future' | 'publish') => {
      const { id } = await createPost(requestUtils, {
        title: 'Story',
        excerpt: 'A summary.',
        status,
        ...(status === 'future' ? { date: '2099-01-01T00:00:00' } : {}),
      });

      await admin.editPost(id);
      await editor.openDocumentSettingsSidebar();
      await fillExcerpt(page, '');
      await topBar(page).getByRole('button', { name: 'Save', exact: true }).click();

      return id;
    };

    const scheduled = await save('future');
    await expect(errorNotice(page)).toHaveCount(1);
    await expect(errorNotice(page)).toContainText('Has a summary');
    expect((await getPost(requestUtils, scheduled)).excerpt.raw).toBe('A summary.');

    const published = await save('publish');
    await expect(page.getByRole('button', { name: 'Dismiss this notice' }).filter({ hasText: 'Post updated.' })).toBeVisible();
    expect((await getPost(requestUtils, published)).excerpt.raw).toBe('');
  });

  test('leaves post types without items alone', async ({ admin, editor, page }) => {
    await admin.createNewPost({ postType: 'page', title: 'About' });
    await expect(topBar(page).getByRole('button', { name: 'Publish', exact: true })).toBeVisible();
    await expect(topBar(page).getByRole('button', { name: /Publication checklist/ })).toHaveCount(0);

    expect(await editor.publishPost()).not.toBeNull();
  });

  test('lets a contributor submit a failing post for review', async ({
    baseURL, browser, browserName, requestUtils,
  }) => {
    const user = { username: 'contributor', password: 'password' };
    await requestUtils.deleteAllUsers();
    await requestUtils.createUser({ ...user, email: 'contributor@example.org', roles: ['contributor'] });

    const context = await browser.newContext({
      baseURL,
      storageState: { cookies: [], origins: [] },
    });
    const page = await context.newPage();
    const editor = new Editor({ page });
    const admin = new Admin({ page, editor, pageUtils: new PageUtils({ page, browserName }) });

    await page.request.post('wp-login.php', { form: { log: user.username, pwd: user.password } });
    await admin.createNewPost({ title: 'Story' });
    await topBar(page).getByRole('button', { name: 'Submit for Review' }).click();
    await expect(getItem(page, 'Not passed', 'Has a summary')).toBeVisible();
    await publishPanel(page).getByRole('button', { name: 'Submit for Review' }).click();

    await expect.poll(async () => (await getPost(requestUtils, await getPostId(page))).status).toBe('pending');
    await context.close();
    await requestUtils.deleteAllUsers();
  });

  test.describe('React items', () => {
    usePlugins('test-react-item');

    test('update instantly and block publishing', async ({
      admin, editor, page, requestUtils,
    }) => {
      await admin.createNewPost({ title: 'A headline that is too long', excerpt: 'A summary.' });
      await topBar(page).getByRole('button', { name: 'Publish', exact: true }).click();

      await expect(getItem(page, 'Not passed', 'Headline is 20 characters or fewer')).toContainText('Cut 7 characters');
      await expect(publishPanel(page).getByRole('button', { name: 'Publish', exact: true })).toBeDisabled();

      await publishPanel(page).getByRole('button', { name: 'Cancel' }).click();
      await editor.canvas.getByRole('textbox', { name: 'Add title' }).fill('Short headline');

      const id = await editor.publishPost();
      expect((await getPost(requestUtils, id as number)).status).toBe('publish');
    });
  });

  test.describe('Items in both PHP and React', () => {
    usePlugins('test-react-item', 'test-shared-item');

    test('have to pass both', async ({ admin, editor, page }) => {
      const headline = editor.canvas.getByRole('textbox', { name: 'Add title' });
      const items = page.getByRole('listitem').filter({ hasText: /headline/i });

      await admin.createNewPost({ title: 'TK', excerpt: 'A summary.' });
      await topBar(page).getByRole('button', { name: 'Publication checklist: 1 to fix' }).click();
      await expect(getItem(page, 'Not passed', 'Has a good headline')).toContainText('Replace TK in the headline.');
      await expect(items).toHaveCount(1);

      await headline.fill('A headline that is too long');
      await expect(getItem(page, 'Not passed', 'Has a good headline')).toContainText('Cut 7 characters');

      await headline.fill('Short headline');
      await expect(getItem(page, 'Passed', 'Has a good headline')).toBeVisible();
    });
  });

  test.describe('Post meta', () => {
    usePlugins('test-meta-box');

    test('is checked before it is saved', async ({
      admin, editor, page, requestUtils,
    }) => {
      await admin.createNewPost({ title: 'Story', excerpt: 'A summary.' });
      await topBar(page).getByRole('button', { name: 'Publication checklist: 1 to fix' }).click();
      await expect(getItem(page, 'Not passed', 'Has a source')).toBeVisible();

      await page.evaluate(() => window.wp.data.dispatch('core/editor').editPost({ meta: { test_source: 'Reporter' } }));
      await expect(getItem(page, 'Passed', 'Has a source')).toBeVisible();

      const id = await editor.publishPost();
      expect((await getPost(requestUtils, id as number)).status).toBe('publish');
    });
  });

  test.describe('Changed items', () => {
    usePlugins('test-changed-items');

    test('can be removed, and added to other post types', async ({ admin, page }) => {
      await admin.createNewPost({ title: 'Story' });
      await topBar(page).getByRole('button', { name: 'Publication checklist: 1 to fix' }).click();
      await expect(getItem(page, 'Not passed', 'Has a summary')).toBeVisible();
      await expect(getItem(page, 'Not passed', 'Has a tag')).toHaveCount(0);

      await admin.createNewPost({ postType: 'page', title: 'About' });
      await topBar(page).getByRole('button', { name: 'Publish', exact: true }).click();
      await expect(getItem(page, 'Not passed', 'Has content')).toBeVisible();
      await expect(getItem(page, 'Not passed', 'Has a summary')).toHaveCount(0);
      await expect(publishPanel(page).getByRole('button', { name: 'Publish', exact: true })).toBeDisabled();
    });
  });
});

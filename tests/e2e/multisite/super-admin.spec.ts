import { execFileSync } from 'node:child_process';

import {
  Admin, Editor, expect, PageUtils, test,
} from '@wordpress/e2e-test-utils-playwright';

import { getItem, getPost } from '../utils';

const siteAdmin = { username: 'siteadmin', password: 'password' };

test.describe('Multisite', () => {
  test.beforeAll(() => {
    // The REST API cannot delete users on a network, so the user is kept between runs.
    execFileSync('npm', [
      'run', 'env:multisite', '--', 'run', 'cli', 'bash', '-c',
      `wp user get ${siteAdmin.username} || wp user create ${siteAdmin.username} siteadmin@example.org --role=administrator --user_pass=${siteAdmin.password}`,
    ]);
  });

  test.afterEach(async ({ requestUtils }) => {
    await requestUtils.deleteAllPosts();
  });

  test('super admins bypass the checklist', async ({
    admin, editor, page, requestUtils,
  }) => {
    await admin.createNewPost({ title: 'Story' });
    await page.getByRole('button', { name: 'Publication checklist: 1 to fix' }).click();
    await expect(page.getByText('1 required item needs attention. You can publish anyway.')).toBeVisible();

    const id = await editor.publishPost();
    expect((await getPost(requestUtils, id as number)).status).toBe('publish');
  });

  test('site administrators do not', async ({ baseURL, browser, browserName }) => {
    const context = await browser.newContext({
      baseURL,
      storageState: { cookies: [], origins: [] },
    });
    const page = await context.newPage();
    const editor = new Editor({ page });
    const admin = new Admin({ page, editor, pageUtils: new PageUtils({ page, browserName }) });

    await page.request.post('wp-login.php', { form: { log: siteAdmin.username, pwd: siteAdmin.password } });
    await admin.createNewPost({ title: 'Story' });
    await page.getByRole('region', { name: 'Editor top bar' }).getByRole('button', { name: 'Publish', exact: true }).click();

    await expect(getItem(page, 'Not passed', 'Has a summary')).toBeVisible();
    await expect(page.getByText('You can publish anyway.')).toHaveCount(0);
    await expect(page.getByRole('region', { name: 'Editor publish' }).getByRole('button', { name: 'Publish', exact: true })).toBeDisabled();
    await context.close();
  });
});

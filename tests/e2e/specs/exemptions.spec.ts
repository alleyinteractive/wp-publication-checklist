import { execFileSync } from 'node:child_process';

import { expect, test } from '@wordpress/e2e-test-utils-playwright';
import type { RequestUtils } from '@wordpress/e2e-test-utils-playwright';

import { usePlugins } from '../utils';
import type { SavedPost } from '../utils';

async function getStatus(requestUtils: RequestUtils, title: string) {
  const posts = await requestUtils.rest<SavedPost[]>({
    path: '/wp/v2/posts',
    params: { context: 'edit', status: 'any' },
  });

  return posts.find((post) => post.title.raw === title)?.status;
}

test.describe('Exemptions', () => {
  usePlugins('test-exemptions');

  test.afterEach(async ({ requestUtils }) => {
    await requestUtils.deleteAllPosts();
  });

  test('an ordinary insert is held', async ({ page, requestUtils }) => {
    await page.request.get('wp-admin/admin-post.php?action=test_insert');

    expect(await getStatus(requestUtils, 'From a request')).toBe('draft');
  });

  test('imports are not checked', async ({ page, requestUtils }) => {
    await page.request.get('wp-admin/admin-post.php?action=test_import');

    expect(await getStatus(requestUtils, 'From an import')).toBe('publish');
  });

  test('cron is not checked', async ({ page, requestUtils }) => {
    await page.request.get('wp-admin/admin-post.php?action=test_schedule');
    await page.request.get('wp-cron.php');

    await expect.poll(() => getStatus(requestUtils, 'From cron')).toBe('publish');
  });

  test('WP-CLI is not checked', async ({ requestUtils }) => {
    execFileSync('npm', [
      'run', 'env:test', '--', 'run', 'cli',
      'wp', 'post', 'create', '--post_title=From WP-CLI', '--post_status=publish',
    ]);

    expect(await getStatus(requestUtils, 'From WP-CLI')).toBe('publish');
  });
});

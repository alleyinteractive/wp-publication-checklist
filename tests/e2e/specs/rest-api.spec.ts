import { expect, test } from '@wordpress/e2e-test-utils-playwright';

import { createPost } from '../utils';

test.describe('REST API', () => {
  test.afterEach(async ({ requestUtils }) => {
    await requestUtils.deleteAllPosts();
  });

  for (const status of ['publish', 'future', 'private'] as const) {
    test(`rejects a failing post with the status ${status}`, async ({ requestUtils }) => {
      await expect(createPost(requestUtils, {
        title: 'Story', status, date: status === 'future' ? '2099-01-01T00:00:00' : undefined,
      })).rejects.toMatchObject({
        code: 'publication_checklist_failed',
        data: { status: 400, items: [{ id: 'test/summary', message: 'Write an excerpt.' }] },
      });
    });
  }

  test('accepts a passing post', async ({ requestUtils }) => {
    const { status } = await createPost(requestUtils, { title: 'Story', excerpt: 'A summary.', status: 'publish' });

    expect(status).toBe('publish');
  });
});

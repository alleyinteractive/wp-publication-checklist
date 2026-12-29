import { expect, test } from '@wordpress/e2e-test-utils-playwright';
import type { RequestUtils } from '@wordpress/e2e-test-utils-playwright';

import { getPost } from '../utils';

async function publish(requestUtils: RequestUtils, excerpt: string) {
  const { username, password } = requestUtils.user;
  const member = (name: string, value: string) => `<member><name>${name}</name><value><string>${value}</string></value></member>`;
  const param = (value: string) => `<param><value>${value}</value></param>`;
  const response = await requestUtils.request.post('xmlrpc.php', {
    headers: { 'Content-Type': 'text/xml' },
    data: `<?xml version="1.0"?><methodCall><methodName>wp.newPost</methodName><params>
      ${param('<int>1</int>')}
      ${param(`<string>${username}</string>`)}
      ${param(`<string>${password}</string>`)}
      ${param(`<struct>${member('post_title', 'Story')}${member('post_excerpt', excerpt)}${member('post_status', 'publish')}</struct>`)}
    </params></methodCall>`,
  });
  const [, id] = (await response.text()).match(/<string>(\d+)<\/string>/) ?? [];

  return getPost(requestUtils, Number(id));
}

test.describe('XML-RPC', () => {
  test.afterEach(async ({ requestUtils }) => {
    await requestUtils.deleteAllPosts();
  });

  test('saves a failing post without publishing it', async ({ requestUtils }) => {
    expect(await publish(requestUtils, '')).toMatchObject({ status: 'draft', title: { raw: 'Story' } });
  });

  test('publishes a passing post', async ({ requestUtils }) => {
    expect((await publish(requestUtils, 'A summary.')).status).toBe('publish');
  });
});

import type { FullConfig } from '@playwright/test';
import { RequestUtils } from '@wordpress/e2e-test-utils-playwright';

/**
 * Log in, and undo anything that an interrupted run left behind.
 */
export default async function globalSetup(config: FullConfig) {
  const { baseURL, storageState } = config.projects[0].use;
  const requestUtils = await RequestUtils.setup({
    baseURL,
    storageStatePath: storageState as string,
  });

  await requestUtils.setupRest();

  const testPlugins = Object.entries(await requestUtils.getPluginsMap())
    .filter(([, file]) => file.startsWith('wp-publication-checklist-e2e/'))
    .map(([slug]) => slug);

  // Changing plugins in parallel loses updates, because they are stored in one option.
  for (const slug of testPlugins) {
    await requestUtils.deactivatePlugin(slug);
  }

  await requestUtils.activatePlugin('test-checklist-items');
  await requestUtils.deleteAllPosts();
  await requestUtils.deleteAllPages();
  await requestUtils.deleteAllMedia();
  await requestUtils.deleteAllUsers();
  await requestUtils.resetPreferences();
}

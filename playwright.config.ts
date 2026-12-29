import { defineConfig, devices } from '@playwright/test';

export default defineConfig({
  testDir: './tests/e2e/specs',
  outputDir: './artifacts/test-results',
  globalSetup: './tests/e2e/global-setup.ts',
  forbidOnly: !!process.env.CI,
  retries: process.env.CI ? 2 : 0,
  // The tests share one site, and turn plugins on and off.
  workers: 1,
  reporter: process.env.CI
    ? [['github'], ['html', { open: 'never', outputFolder: './artifacts/report' }]]
    : 'list',
  use: {
    ...devices['Desktop Chrome'],
    baseURL: process.env.WP_BASE_URL ?? 'http://localhost:8889/',
    contextOptions: { reducedMotion: 'reduce' },
    // Where @wordpress/e2e-test-utils-playwright saves the login.
    storageState: './artifacts/storage-states/admin.json',
    // Quick Edit reads the site's dates in the browser's timezone. In a timezone behind the site's,
    // a new draft looks scheduled, and "Published" is missing from its statuses.
    timezoneId: 'UTC',
    actionTimeout: 10_000,
    screenshot: 'only-on-failure',
    trace: 'retain-on-failure',
  },
  projects: [{ name: 'chromium' }],
});

import { defineConfig } from '@playwright/test';

import baseConfig from './playwright.config';

const storageState = './artifacts/storage-states/multisite-admin.json';

// The `requestUtils` fixture reads its login from here.
process.env.STORAGE_STATE_PATH = storageState;

export default defineConfig(baseConfig, {
  testDir: './tests/e2e/multisite',
  outputDir: './artifacts/multisite-test-results',
  reporter: process.env.CI
    ? [['github'], ['html', { open: 'never', outputFolder: './artifacts/multisite-report' }]]
    : 'list',
  use: {
    baseURL: process.env.WP_MULTISITE_BASE_URL ?? 'http://localhost:8890/',
    storageState,
  },
});

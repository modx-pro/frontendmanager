const { defineConfig } = require('@playwright/test');

module.exports = defineConfig({
  testDir: './tests/e2e',
  retries: process.env.CI ? 1 : 0,
  reporter: process.env.CI ? 'github' : 'list',
  use: {
    baseURL: process.env.FM_E2E_BASE_URL || 'http://127.0.0.1:18090',
    screenshot: 'only-on-failure',
    trace: 'retain-on-failure',
  },
});

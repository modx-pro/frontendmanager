// Smoke test of the FrontendManager panel on a real MODX stand.
// Requires a running site with admin / AdminAdmin1 (see README or the stand scripts).
const { test, expect } = require('@playwright/test');

test('the panel opens a manager page and closes on Escape', async ({ page }) => {
  await page.goto('/manager/');
  await page.fill('#modx-login-username', 'admin');
  await page.fill('#modx-login-password', 'AdminAdmin1');
  await page.click('#modx-login-btn');
  await page.waitForURL(/manager/);

  await page.goto('/');
  const panel = page.locator('.fm-panel');
  await expect(panel).toBeVisible();
  await expect(page.locator('body')).toHaveClass(/fm/);

  await panel.locator('a[href*="system/settings"]').click();
  const iframe = page.locator('#fm-modal iframe');
  await expect(iframe).toBeVisible();
  await expect(iframe).toHaveAttribute('title', /.+/);

  await page.keyboard.press('Escape');
  await expect(page.locator('#fm-modal')).toHaveCount(0);
});

test('clearing the cache from the panel reloads the page', async ({ page }) => {
  await page.goto('/manager/');
  await page.fill('#modx-login-username', 'admin');
  await page.fill('#modx-login-password', 'AdminAdmin1');
  await page.click('#modx-login-btn');
  await page.waitForURL(/manager/);

  await page.goto('/');
  const link = page.locator('a[data-action="cache"]');
  if (await link.count() === 0) {
    test.skip(true, 'the user has no empty_cache permission');
  }
  await link.click();
  await page.waitForLoadState('load');
  await expect(page.locator('.fm-panel')).toBeVisible();
});

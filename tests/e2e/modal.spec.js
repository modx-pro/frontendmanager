// The modal must be a labelled dialog that keeps the keyboard focus inside.
const { test, expect } = require('@playwright/test');
const { login } = require('./support');

test.beforeEach(async ({ page }) => {
  await login(page);
  await page.goto('/');
});

test('the modal is a labelled dialog and keeps the focus', async ({ page }) => {
  test.setTimeout(60000);
  const opener = page.locator('.fm-row a[href*="system/settings"]');
  await opener.click();

  const modal = page.locator('#fm-modal');
  await expect(modal).toHaveAttribute('role', 'dialog');
  await expect(modal).toHaveAttribute('aria-modal', 'true');
  await expect(modal).toHaveAttribute('aria-label', /.+/);
  expect(await modal.getAttribute('aria-label')).toBe(await modal.locator('iframe').getAttribute('title'));

  // The page behind the dialog is inert while it is open.
  expect(await page.evaluate(() => document.querySelector('.fm-panel').inert)).toBe(true);

  const close = modal.locator('.fm-btn-close');
  await expect(close).toBeFocused();
  await expect(close).toHaveAttribute('aria-label', /.+/);

  // Shift+Tab from the first focusable element wraps to the iframe.
  await page.keyboard.press('Shift+Tab');
  expect(await page.evaluate(() => document.activeElement && document.activeElement.tagName)).toBe('IFRAME');

  // Escape closes the dialog and returns the focus to the opener.
  await close.focus();
  await page.keyboard.press('Escape');
  await expect(page.locator('#fm-modal')).toHaveCount(0);
  await expect(opener).toBeFocused();
  expect(await page.evaluate(() => document.querySelector('.fm-panel').inert)).toBe(false);
});

test('open() appends frame=1 to any URL', async ({ page }) => {
  const cases = [
    ['/manager/', '/manager/?frame=1'],
    ['/manager/?a=welcome', '/manager/?a=welcome&frame=1'],
    ['/manager/#section', '/manager/?frame=1#section'],
  ];

  for (const [input, expected] of cases) {
    await page.evaluate((url) => frontendManager.open(url), input);
    expect(await page.locator('#fm-modal iframe').getAttribute('src')).toBe(expected);
    await page.keyboard.press('Escape');
    await expect(page.locator('#fm-modal')).toHaveCount(0);
  }
});

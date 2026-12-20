// Smoke test of the FrontendManager panel on a real MODX stand.
// Requires a running site with admin / AdminAdmin1 (the stand setup scripts create it).
const { test, expect } = require('@playwright/test');
const { login } = require('./support');

test.beforeEach(async ({ page }) => {
  await login(page);
  await page.goto('/');
  await expect(page.locator('.fm-panel')).toBeVisible();
});

test('every panel link opens the manager iframe', async ({ page }) => {
  test.setTimeout(120000);
  // The orders page needs a shop, which the stand does not install.
  const links = page.locator('.fm-row a[data-action="iframe"]:not([href*="mgr/orders"])');
  const count = await links.count();
  expect(count).toBeGreaterThan(0);

  for (let i = 0; i < count; i++) {
    const href = await links.nth(i).getAttribute('href');
    await links.nth(i).click();

    const iframe = page.locator('#fm-modal iframe');
    await expect(iframe).toHaveAttribute('src', /frame=1/);
    await expect(iframe).toHaveAttribute('title', /.+/);
    await expect.poll(
      () => iframe.evaluate((el) => (el.contentDocument ? el.contentDocument.title : '')),
      { timeout: 15000, message: `the iframe for ${href} did not load` }
    ).not.toBe('');
    const title = await iframe.evaluate((el) => el.contentDocument.title);
    expect(title, `the iframe for ${href} shows an error page`).not.toMatch(/^(Ошибка|Error) \| MODX Revolution$/);

    await page.keyboard.press('Escape');
    await expect(page.locator('#fm-modal')).toHaveCount(0);
  }
});

test('the mode button hides and reveals the panel', async ({ page }) => {
  const body = page.locator('body');
  await expect(body).not.toHaveClass(/fm-hide/);
  await page.locator('.fm-mode').click();
  await expect(body).toHaveClass(/fm-hide/);
  await page.locator('.fm-mode').click();
  await expect(body).not.toHaveClass(/fm-hide/);
});

test('modifier or keyboard click on the MODX icon does not toggle the panel', async ({ page }) => {
  const modifier = process.platform === 'darwin' ? 'Meta' : 'Control';
  // The browser opens a new tab for the manager link; headless may suppress it.
  const popupPromise = page.waitForEvent('popup', { timeout: 3000 }).catch(() => null);
  await page.locator('.fm-mode').click({ modifiers: [modifier] });
  const popup = await popupPromise;
  if (popup) {
    await popup.close();
  }

  // Enter follows the link too (detail 0), it must not hide the panel either.
  await page.locator('.fm-mode').focus();
  const enterPopup = page.waitForEvent('popup', { timeout: 3000 }).catch(() => null);
  await page.keyboard.press('Enter');
  const tab = await enterPopup;
  if (tab) {
    await tab.close();
  }

  // The click handler must not prevent the default link action nor hide the panel.
  await expect(page.locator('body')).not.toHaveClass(/fm-hide/);
});

test('clearing the cache from the panel reloads the page', async ({ page }) => {
  const link = page.locator('a[data-action="cache"]');
  if (await link.count() === 0) {
    test.skip(true, 'the user has no empty_cache permission');
  }

  await page.evaluate(() => { window.fmBeforeReload = true; });
  const loaded = page.waitForEvent('load');
  const responded = page.waitForResponse((response) => response.url().includes('connector.php') && response.request().method() === 'POST');
  await link.click();

  const response = await responded;
  expect(response.ok()).toBeTruthy();
  await loaded;
  expect(await page.evaluate(() => window.fmBeforeReload)).toBeUndefined();
});

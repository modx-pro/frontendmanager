// Saving a resource inside the FM iframe must reload the parent page (manager.js hook).
const { test, expect } = require('@playwright/test');

test('saving a resource from the iframe reloads the parent page', async ({ page }) => {
  test.setTimeout(60000);
  await page.goto('/manager/');
  await page.fill('#modx-login-username', 'admin');
  await page.fill('#modx-login-password', 'AdminAdmin1');
  await page.click('#modx-login-btn');
  await expect(page.locator('#modx-leftbar')).toBeVisible();

  await page.goto('/');
  const editLink = page.locator('.fm-row a[href*="resource/update"]');
  const href = await editLink.getAttribute('href');
  await editLink.click();

  const frame = page.frameLocator('#fm-modal iframe');
  const titleInput = frame.locator('#modx-resource-pagetitle');
  await titleInput.waitFor({ timeout: 20000 });
  const oldTitle = await titleInput.inputValue();
  await titleInput.fill(oldTitle + ' fm-check');

  const reloaded = page.waitForEvent('load', { timeout: 10000 }).then(() => true).catch(() => false);
  await frame.locator('#modx-abtn-save').click();
  expect(await reloaded, 'the parent page was not reloaded after saving').toBe(true);

  // Restore the title.
  await page.goto('/manager/' + href.replace(/^.*?(\?)/, '$1'));
  await page.locator('#modx-resource-pagetitle').waitFor({ timeout: 20000 });
  await page.locator('#modx-resource-pagetitle').fill(oldTitle);
  await page.click('#modx-abtn-save');
});

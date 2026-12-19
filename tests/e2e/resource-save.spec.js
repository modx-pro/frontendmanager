// Saving a resource inside the FM iframe must reload the parent page (manager.js hook).
const { test, expect } = require('@playwright/test');
const { login } = require('./support');

test('saving a resource from the iframe reloads the parent page', async ({ page }) => {
  test.setTimeout(90000);
  await login(page);
  await page.goto('/');
  await expect(page.locator('.fm-panel')).toBeVisible();

  const editLink = page.locator('.fm-row a[href*="resource/update"]');
  await expect(editLink).toBeVisible();
  const href = await editLink.getAttribute('href');
  await editLink.click();

  const frame = page.frameLocator('#fm-modal iframe');
  const titleInput = frame.locator('#modx-resource-pagetitle');
  await titleInput.waitFor({ timeout: 20000 });
  const oldTitle = await titleInput.inputValue();

  try {
    await titleInput.fill(oldTitle + ' fm-check');
    const reloaded = page.waitForEvent('load', { timeout: 20000 });
    await frame.locator('#modx-abtn-save').click();
    // Throws when the parent page was not reloaded.
    await reloaded;
  } finally {
    // Always put the title back, even when the check above failed.
    await page.goto(href);
    await page.locator('#modx-resource-pagetitle').waitFor({ timeout: 20000 });
    await page.locator('#modx-resource-pagetitle').fill(oldTitle);
    const saved = page.waitForResponse(
      (response) => response.url().includes('connector') && response.request().method() === 'POST',
      { timeout: 20000 }
    ).catch(() => {});
    await page.click('#modx-abtn-save');
    await saved;
  }
});

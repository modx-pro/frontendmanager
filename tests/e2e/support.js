// Shared helpers for the E2E tests.
async function login(page) {
  await page.goto('/manager/');
  await page.fill('#modx-login-username', 'admin');
  await page.fill('#modx-login-password', 'AdminAdmin1');
  await page.click('#modx-login-btn');
  await page.locator('#modx-leftbar').waitFor();
}

module.exports = { login };

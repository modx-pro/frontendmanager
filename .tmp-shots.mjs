import { chromium } from 'playwright'
import fs from 'node:fs'

const base = process.env.FM_BASE || 'http://127.0.0.1:18094'
const out = '/Users/ibochkarev/Desktop/Projects/Docs/docs/components/frontendmanager/screenshots'
fs.mkdirSync(out, { recursive: true })

const browser = await chromium.launch()
const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } })
const page = await ctx.newPage()

await page.goto(base + '/manager/', { waitUntil: 'domcontentloaded' })
const user = page.locator('#modx-login-username')
if (await user.count()) {
  await user.fill('admin')
  await page.locator('#modx-login-password').fill('AdminAdmin1')
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
    page.locator('#modx-login-btn').click(),
  ])
}
console.log('after login:', page.url())

await page.goto(base + '/', { waitUntil: 'domcontentloaded' })
await page.waitForSelector('.fm-panel', { timeout: 20000 })
await page.waitForTimeout(800)
await page.screenshot({ path: out + '/frontendmanager-panel-top.png' })
console.log('panel shot')

await page.locator('.fm-mode').click()
await page.waitForTimeout(400)
await page.screenshot({ path: out + '/frontendmanager-panel-hidden.png' })
await page.locator('.fm-mode').click()
await page.waitForTimeout(400)

const link = page.locator('.fm-row a[data-action="iframe"]').first()
await link.click()
await page.waitForSelector('#fm-modal iframe', { timeout: 10000 })
await page.waitForTimeout(4000)
await page.screenshot({ path: out + '/frontendmanager-modal-iframe.png' })
console.log('modal shot')

await page.keyboard.press('Escape')
await page.waitForTimeout(500)

const files = fs.readdirSync(out)
console.log('files:', files.join(', '))
await browser.close()

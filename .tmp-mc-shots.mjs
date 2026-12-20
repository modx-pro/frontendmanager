import { chromium } from 'playwright'
import fs from 'node:fs'

const base = process.env.MC_BASE || 'http://127.0.0.1:8053'
const out = '/Users/ibochkarev/Desktop/Projects/Docs/docs/components/modalconsole/screenshots'
fs.mkdirSync(out, { recursive: true })

const browser = await chromium.launch()
const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } })
const page = await ctx.newPage()

await page.goto(base + '/manager/', { waitUntil: 'domcontentloaded' })
const user = page.locator('#modx-login-username')
if (await user.count()) {
  await user.fill('admin')
  await page.locator('#modx-login-password').fill('modalconsole')
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
    page.locator('#modx-login-btn').click(),
  ])
}
console.log('after login:', page.url())

await page.waitForSelector('#modalconsole-link', { timeout: 30000 })
await page.screenshot({ path: out + '/modalconsole-icon.png', clip: { x: 0, y: 0, width: 720, height: 54 } })
console.log('icon shot')

await page.locator('#modalconsole-link').click()
await page.waitForSelector('#modalconsole-window', { state: 'visible', timeout: 15000 })
await page.waitForTimeout(1200)

const setCode = async (code) => page.evaluate((c) => {
  const ed = Ext.getCmp('modalconsole-editor')
  if (ed && typeof ed.setValue === 'function') { ed.setValue(c); return 'setValue' }
  if (ed && ed.editor && typeof ed.editor.setValue === 'function') { ed.editor.setValue(c); return 'editor.setValue' }
  const ta = document.querySelector('#modalconsole-editor textarea')
  if (ta) { ta.value = c; return 'textarea' }
  return 'none'
}, code)

console.log('set code:', await setCode("return $modx->getCount('modResource');"))
await page.evaluate(() => Ext.getCmp('modalconsole-execute').fireEvent('click', Ext.getCmp('modalconsole-execute')))
await page.waitForTimeout(3500)
await page.screenshot({ path: out + '/modalconsole-window.png' })
console.log('window shot')

console.log('set code:', await setCode("throw new RuntimeException('Тестовая ошибка консоли');"))
await page.evaluate(() => Ext.getCmp('modalconsole-execute').fireEvent('click', Ext.getCmp('modalconsole-execute')))
await page.waitForTimeout(3000)
await page.screenshot({ path: out + '/modalconsole-error.png' })
console.log('error shot')

console.log('files:', fs.readdirSync(out).join(', '))
await browser.close()

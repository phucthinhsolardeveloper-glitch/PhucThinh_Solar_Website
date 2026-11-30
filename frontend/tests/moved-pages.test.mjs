import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import test from 'node:test'

const plugin = readFileSync(new URL('../server/plugins/moved-pages.ts', import.meta.url), 'utf8')

// Runtime behaviour: tools/visual-tests/audit/redirect-ssr.mjs against a built server.
test('moved pages are looked up for unmatched routes, rendered through the internal error page', () => {
  assert.match(plugin, /const ERROR_PAGE = '\/__nuxt_error'/)
  assert.match(plugin, /query\.get\('url'\) !== original\.path/)
  assert.match(plugin, /createHmac\('sha256', REQUEST_SECRET\)/)
  assert.match(plugin, /event\.path\.split\('\?'\)\[0\] === ERROR_PAGE/)
  assert.match(plugin, /path\.startsWith\('\/_'\)/)
  assert.match(plugin, /function samePath/)
})

test('only a GET or HEAD answering 404 is redirected, so retired pages keep their 410', () => {
  assert.match(plugin, /status !== 404 \|\| \(method !== 'GET' && method !== 'HEAD'\)/)
  assert.match(plugin, /const method = original\.method/)
})

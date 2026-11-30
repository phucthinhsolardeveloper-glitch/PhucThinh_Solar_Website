// Checks moved-page 301s and SSR canonicals against a built Nuxt server, with a stand-in backend.
//   cd frontend && npm run build && node ../tools/visual-tests/audit/redirect-ssr.mjs
// The stand-in answers /api/v1/redirect from MOVES; every other API call is a 404, unless SITE_ORIGIN
// is set (e.g. https://phucthinhsolar.com), then it is read from that site's public GET bridge.
import { spawn } from 'node:child_process'
import { createServer, get as httpGet } from 'node:http'
import { resolve } from 'node:path'

const API_PORT = 8090
const APP_PORT = Number(process.env.APP_PORT || 3197)
const server = resolve(process.env.NUXT_SERVER || '.output/server/index.mjs')
const article = '/4-luu-y-quan-trong-khi-lap-dat-va-su-dung-den-nang-luong-mat-troi'
const warranty = '/ho-tro/chinh-sach-bao-hanh-bao-tri-va-ho-tro-ky-thuat/'
const MOVES = {
  [`/solution${article}`]: article,
  '/ho-tro/chinh-sach-bao-hanh': warranty,
  '/tags-san-pham/blue-carbon': '/thuong-hieu/blue-carbon/',
  '/mot/duong/dan/khong/co/trang': '/san-pham/',
  '/loop/path': '/loop/path/',
  '/unsafe-target': 'https://evil.example/',
}

let lookupEnabled = true
const api = createServer(async (request, response) => {
  const url = new URL(request.url, 'http://stand-in')
  const send = (status, body) => { response.writeHead(status, { 'content-type': 'application/json' }); response.end(body) }
  if (request.method !== 'GET') return send(405, '{}')
  if (url.pathname === '/api/v1/redirect') {
    const location = MOVES[(url.searchParams.get('path') || '').replace(/\/$/, '')]
    return location ? send(200, JSON.stringify({ location })) : send(404, '{}')
  }
  if (url.pathname === '/api/v1/order-lookup') return send(200, JSON.stringify({ schemaVersion: 1, enabled: lookupEnabled }))
  if (!process.env.SITE_ORIGIN) return send(404, '{}')
  const upstream = await fetch(new URL(url.pathname.replace('/api/v1/', '/_api/') + url.search, process.env.SITE_ORIGIN))
  send(upstream.status, await upstream.text())
})
await new Promise((done) => api.listen(API_PORT, '127.0.0.1', done))
const app = spawn(process.execPath, [server], {
  env: { ...process.env, HOST: '127.0.0.1', PORT: String(APP_PORT), NUXT_API_ORIGIN: `http://127.0.0.1:${API_PORT}` },
  stdio: ['ignore', 'ignore', 'inherit'],
})

const get = (path) => fetch(`http://127.0.0.1:${APP_PORT}${path}`, { redirect: 'manual', headers: { accept: 'text/html' } })
let failed = 0
const check = (label, ok, detail) => {
  if (!ok) failed++
  console.log(`${ok ? 'PASS' : 'FAIL'} ${label} ${detail}`)
}

try {
  for (let i = 0; i < 100; i++) {
    try { await get('/robots.txt'); break } catch { await new Promise((done) => setTimeout(done, 100)) }
  }
  const moved = [
    [`/solution${article}/`, article],
    [`/solution${article}`, article],
    ['/ho-tro/chinh-sach-bao-hanh/', warranty],
    ['/tags-san-pham/blue-carbon/', '/thuong-hieu/blue-carbon/'],
    ['/mot/duong/dan/khong/co/trang?utm_source=x', '/san-pham/?utm_source=x'],
  ]
  for (const [from, to] of moved) {
    const response = await get(from)
    const location = response.headers.get('location')
    check(`301 ${from}`, response.status === 301 && location === to, `-> ${response.status} ${location ?? ''}`)
  }
  for (const [from, to] of moved) {
    const response = await fetch(`http://127.0.0.1:${APP_PORT}${from}`, { method: 'HEAD', redirect: 'manual', headers: { accept: 'text/html' } })
    check(`301 HEAD ${from}`, response.status === 301 && response.headers.get('location') === to, `-> ${response.status}`)
  }
  // Node's fetch adds sec-fetch-mode, which Nuxt reads as a script request; crawlers do not send it.
  const anyType = await new Promise((done, fail) => httpGet(`http://127.0.0.1:${APP_PORT}/tags-san-pham/blue-carbon/`, { headers: { accept: '*/*' } },
    (response) => { response.resume(); done({ status: response.statusCode }) }).on('error', fail))
  check('301 for a crawler that accepts anything', anyType.status === 301, `-> ${anyType.status}`)
  const asApi = await fetch(`http://127.0.0.1:${APP_PORT}/tags-san-pham/blue-carbon/`, { redirect: 'manual', headers: { accept: 'application/json' } })
  check('a JSON client keeps the JSON 404', asApi.status === 404 && /json/.test(asApi.headers.get('content-type') ?? ''), `-> ${asApi.status}`)
  const unknownHead = await fetch(`http://127.0.0.1:${APP_PORT}/khong-co-trang-nay/a/b`, { method: 'HEAD', redirect: 'manual' })
  check('HEAD of an unknown address stays 404', unknownHead.status === 404, `-> ${unknownHead.status}`)
  for (const path of ['/khong-co-trang-nay/a/b', '/product/khong-co-san-pham', '/__nuxt_error?url=/tags-san-pham/blue-carbon/']) {
    const response = await get(path)
    const expected = path.startsWith('/product/') && !process.env.SITE_ORIGIN ? [404, 502] : [404]
    check(`keeps error ${path}`, expected.includes(response.status) && !response.headers.get('location'), `-> ${response.status}`)
  }
  const directError = await get('/__nuxt_error?url=/tags-san-pham/blue-carbon/&status=404')
  check('direct internal error endpoint cannot redirect a caller-selected path', directError.status === 404 && !directError.headers.get('location'), `-> ${directError.status} ${directError.headers.get('location') ?? ''}`)
  const spoofedErrorPost = await fetch(`http://127.0.0.1:${APP_PORT}/__nuxt_error?url=/tags-san-pham/blue-carbon/&status=404`, { method: 'POST', redirect: 'manual', headers: { accept: 'text/html', 'x-pts-request-method': 'GET' } })
  check('direct internal error endpoint ignores a spoofed method header', spoofedErrorPost.status !== 301 && !spoofedErrorPost.headers.get('location'), `-> ${spoofedErrorPost.status}`)
  const loop = await get('/loop/path')
  check('a self-targeting redirect does not create a slash loop', loop.status === 404 && !loop.headers.get('location'), `-> ${loop.status} ${loop.headers.get('location') ?? ''}`)
  const unsafe = await get('/unsafe-target')
  check('an external redirect target is rejected', unsafe.status === 404 && !unsafe.headers.get('location'), `-> ${unsafe.status} ${unsafe.headers.get('location') ?? ''}`)
  const posted = await fetch(`http://127.0.0.1:${APP_PORT}/tags-san-pham/blue-carbon/`, { method: 'POST', redirect: 'manual', headers: { accept: 'text/html', 'x-pts-request-method': 'GET' } })
  check('POST is not redirected', posted.status !== 301 && !posted.headers.get('location'), `-> ${posted.status}`)
  const lookup = await get('/tra-cuu-don-hang?ma=PTS-KHONG-CO')
  const lookupPath = await get('/tra-cuu-don-hang/')
  const html = await (lookupPath.status === 200 ? lookupPath : lookup).text()
  const canonicals = [...html.matchAll(/<link[^>]+rel="canonical"[^>]+href="([^"]*)"/g)].map((m) => m[1])
  const ogUrl = html.match(/<meta[^>]+property="og:url"[^>]+content="([^"]*)"/)?.[1]
  const expected = 'https://phucthinhsolar.com/tra-cuu-don-hang/'
  check('order lookup SSR canonical', canonicals.length === 1 && canonicals[0] === expected, `-> ${canonicals.join(',')}`)
  check('order lookup SSR og:url', ogUrl === expected, `-> ${ogUrl}`)
  check('order lookup SSR robots', /<meta name="robots" content="index, follow"/.test(html), '')
  const spoofed = await (await fetch(`http://127.0.0.1:${APP_PORT}/tra-cuu-don-hang/?code=SECRET`, { headers: { 'x-forwarded-host': 'evil.example' } })).text()
  check('order lookup canonical ignores query and forwarded host', spoofed.includes(`rel="canonical" href="${expected}"`), '')
  lookupEnabled = false
  const hidden = await get('/tra-cuu-don-hang/')
  check('order lookup switched off answers 404', hidden.status === 404, `-> ${hidden.status}`)
} finally {
  app.kill()
  api.close()
}
process.exit(failed ? 1 : 0)

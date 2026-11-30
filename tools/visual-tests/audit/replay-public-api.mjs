// GET-only replay of public production data for comparing two storefront builds on the same input: each upstream URL
// is fetched once and cached, thumbnails are made locally, writes get 204 and go nowhere.
//
//   node audit/replay-public-api.mjs <repo root> <cache folder>
//   NUXT_API_ORIGIN=http://127.0.0.1:8090 PORT=3199 node .output/server/index.mjs
import { createServer } from 'node:http'
import { readFileSync, writeFileSync, existsSync, mkdirSync } from 'node:fs'
import { createHash } from 'node:crypto'
import { createRequire } from 'node:module'
const sharp = createRequire(process.argv[2] + '/frontend/package.json')('sharp')
const dir = process.argv[3]; mkdirSync(dir, { recursive: true })
async function upstream(path) {
  const key = dir + '/' + createHash('sha1').update(path).digest('hex')
  if (existsSync(key)) return { ...JSON.parse(readFileSync(key + '.json')), body: readFileSync(key) }
  const r = await fetch('https://phucthinhsolar.com' + path, { redirect: 'manual', headers: { 'user-agent': 'local-perf-replay' } })
  const meta = { status: r.status, type: r.headers.get('content-type') || 'application/octet-stream', location: r.headers.get('location') }
  const body = Buffer.from(await r.arrayBuffer()); writeFileSync(key, body); writeFileSync(key + '.json', JSON.stringify(meta))
  return { ...meta, body }
}
createServer(async (req, res) => {
  try {
    if (req.method !== 'GET' && req.method !== 'HEAD') { res.writeHead(204); return res.end() }
    const thumb = req.url.match(/^\/thumbs\/(\d+)x(\d+)x(\d)(\/.*)$/)
    if (thumb) {
      let [, w, h, mode, path] = thumb; w = +w; h = +h
      const webp = /\.(jpe?g|png)\.webp$/i.test(path); if (webp) path = path.slice(0, -5)
      const src = await upstream(path)
      if (src.status !== 200) { res.writeHead(404); return res.end() }
      const meta = await sharp(src.body).metadata()
      if (mode === '3') { if (meta.height * w / meta.width > h) w = Math.round(meta.width * h / meta.height); else h = Math.round(meta.height * w / meta.width) }
      let img = sharp(src.body).resize(w, h, { fit: mode === '2' ? 'contain' : 'cover', background: '#fff' })
      const out = webp || meta.format === 'webp' ? 'webp' : meta.format === 'jpeg' ? 'jpeg' : 'png'
      img = img.toFormat(out, out === 'webp' ? { quality: 82 } : out === 'jpeg' ? { quality: 86 } : {})
      res.writeHead(200, { 'content-type': 'image/' + out, 'cache-control': 'public, max-age=600' }); return res.end(await img.toBuffer())
    }
    const r = await upstream(req.url)
    const headers = { 'content-type': r.type }; if (r.location) headers.location = r.location
    res.writeHead(r.status, headers); res.end(r.body)
  } catch (e) { res.writeHead(502); res.end(String(e)) }
}).listen(8090, '127.0.0.1')

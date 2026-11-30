import { createHmac, randomBytes, timingSafeEqual } from 'node:crypto'
import type { H3Event } from 'h3'
import { fetchBackendPayload } from '../utils/backend-api'

type Moved = { location: string }

function isMoved(value: unknown): value is Moved {
  return value !== null && typeof value === 'object' && !Array.isArray(value)
    && typeof (value as Moved).location === 'string'
    && /^\/(?!\/)[^\s?#\\]*$/.test((value as Moved).location)
}

const ERROR_PAGE = '/__nuxt_error'
const REQUEST_HEADER = 'x-pts-original-request'
const REQUEST_SECRET = randomBytes(32)
type OriginalRequest = { path: string, method: string }

/**
 * The address the visitor asked for and the status being answered. A page that fails to match a route (or throws)
 * is rendered by an internal GET of /__nuxt_error, which carries both in its query.
 */
function trustedRequest(event: H3Event): OriginalRequest | undefined {
  const token = getRequestHeader(event, REQUEST_HEADER)
  if (!token) return
  const [payload, signature, extra] = token.split('.')
  if (!payload || !signature || extra !== undefined) return
  const expected = createHmac('sha256', REQUEST_SECRET).update(payload).digest()
  let actual: Buffer
  try { actual = Buffer.from(signature, 'base64url') } catch { return }
  if (actual.length !== expected.length || !timingSafeEqual(actual, expected)) return
  try {
    const value = JSON.parse(Buffer.from(payload, 'base64url').toString('utf8')) as Partial<OriginalRequest>
    if (typeof value.path !== 'string' || !value.path.startsWith('/') || value.path.startsWith('//') || typeof value.method !== 'string') return
    return { path: value.path, method: value.method }
  } catch {
    return
  }
}

function requested(path: string, statusCode: number | undefined, original: OriginalRequest): { url: string, status: number | undefined } {
  if (path.split('?')[0] !== ERROR_PAGE) return { url: path, status: statusCode }
  // __nuxt_error is also routable by a client. Its query must match the signed request that entered Nuxt.
  const query = new URLSearchParams(path.slice(path.indexOf('?') + 1))
  if (query.get('url') !== original.path) return { url: '', status: undefined }
  return { url: original.path, status: Number(query.get('status') || query.get('statusCode')) }
}

function samePath(left: string, right: string): boolean {
  const normalise = (value: string) => value.toLowerCase().replace(/\/+$/, '') || '/'
  return normalise(left) === normalise(right)
}

// A page that answers 404 may have been renamed: the backend keeps "old address => new address"
// (written when a slug changes), so shared and indexed links land on the page with a 301.
export default defineNitroPlugin((nitroApp) => {
  nitroApp.hooks.hook('request', (event) => {
    // Nuxt's internal error request reuses this header. Direct requests to the error route have no valid signature.
    if (event.path.split('?')[0] === ERROR_PAGE) return
    const payload = Buffer.from(JSON.stringify({ path: event.path, method: event.method })).toString('base64url')
    event.node.req.headers[REQUEST_HEADER] = `${payload}.${createHmac('sha256', REQUEST_SECRET).update(payload).digest('base64url')}`
  })
  nitroApp.hooks.hook('render:response', async (response, { event }) => {
    const original = trustedRequest(event)
    if (!original) return
    const { url, status } = requested(event.path, response.statusCode, original)
    const method = original.method
    // HEAD (link checkers, preview crawlers) must answer like GET.
    if (status !== 404 || (method !== 'GET' && method !== 'HEAD')) return
    const path = url.split('?')[0] || '/'
    if (!path.startsWith('/') || path.startsWith('/_') || path.startsWith('/api/') || path.length > 500) return
    try {
      const moved = await fetchBackendPayload(event, {
        endpoint: '/api/v1/redirect',
        query: { path },
        validate: isMoved,
        invalidMessage: 'Invalid redirect',
        unavailableMessage: 'redirect lookup unavailable',
        passThroughStatuses: [404],
      })
      if (samePath(path, moved.location)) return
      const query = url.includes('?') ? url.slice(url.indexOf('?')) : ''
      response.statusCode = 301
      response.statusMessage = 'Moved Permanently'
      response.headers = { ...response.headers, location: moved.location + query, 'cache-control': 'public, max-age=3600' }
      response.body = ''
    } catch {
      // Not moved, or the lookup failed: keep the normal 404 page.
    }
  })
})

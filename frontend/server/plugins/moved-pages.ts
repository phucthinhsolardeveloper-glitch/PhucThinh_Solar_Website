import { fetchBackendPayload } from '../utils/backend-api'

type Moved = { location: string }

function isMoved(value: unknown): value is Moved {
  return value !== null && typeof value === 'object' && !Array.isArray(value)
    && typeof (value as Moved).location === 'string'
    && /^\/(?!\/)[^\s?#\\]*$/.test((value as Moved).location)
}

const ERROR_PAGE = '/__nuxt_error'
const METHOD_HEADER = 'x-pts-request-method'

/**
 * The address the visitor asked for and the status being answered. A page that fails to match a route (or throws)
 * is rendered by an internal GET of /__nuxt_error, which carries both in its query.
 */
function requested(path: string, statusCode: number | undefined): { url: string, status: number | undefined } {
  if (!path.startsWith(`${ERROR_PAGE}?`)) return { url: path, status: statusCode }
  const query = new URLSearchParams(path.slice(ERROR_PAGE.length + 1))
  return { url: query.get('url') || '', status: Number(query.get('status') || query.get('statusCode')) }
}

// A page that answers 404 may have been renamed: the backend keeps "old address => new address"
// (written when a slug changes), so shared and indexed links land on the page with a 301.
export default defineNitroPlugin((nitroApp) => {
  // The internal error render is always a GET: remember the visitor's method (overwriting anything the client sent).
  nitroApp.hooks.hook('request', (event) => {
    if (!event.path.startsWith(ERROR_PAGE)) event.node.req.headers[METHOD_HEADER] = event.method
  })
  nitroApp.hooks.hook('render:response', async (response, { event }) => {
    const { url, status } = requested(event.path, response.statusCode)
    const method = getRequestHeader(event, METHOD_HEADER) || event.method
    if (status !== 404 || method !== 'GET') return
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

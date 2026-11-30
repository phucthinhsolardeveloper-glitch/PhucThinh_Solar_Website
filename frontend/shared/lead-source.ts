// Same order and limits as Laravel's LeadSource: Google click ids first, so they survive the 255-character cap.
const campaignKeys = ['gclid', 'gbraid', 'wbraid', 'utm_source', 'utm_medium', 'utm_campaign', 'fbclid'] as const
const clickIds = new Set(['gclid', 'gbraid', 'wbraid', 'fbclid'])
const clickIdCode = /^[A-Za-z0-9._-]{1,200}$/
const publicPath = /^\/(?:[A-Za-z0-9._-]+(?:\/[A-Za-z0-9._-]+)*\/?)?$/
const reservedPath = /^\/(?:admin|api|_api|upload|thumbs|livewire|health|xem-truoc)(?:\/|$)/i
const campaignCode = /^[A-Za-z0-9._-]{1,60}$/
export const LEAD_CAMPAIGN_KEY = 'pts-lead-campaign'
/** An ad click is remembered this long on the device, so a lead sent on a later visit still carries it. */
export const LEAD_CAMPAIGN_DAYS = 30

function safeCampaign(params: URLSearchParams): string {
  const query = new URLSearchParams()
  for (const key of campaignKeys) {
    const code = params.get(key)
    if (code && (clickIds.has(key) ? clickIdCode : campaignCode).test(code)) query.set(key, code)
  }
  return query.toString()
}

export function leadCampaignFromUrl(value: string): string {
  try {
    const url = new URL(value)
    return ['http:', 'https:'].includes(url.protocol) ? safeCampaign(url.searchParams) : ''
  } catch {
    return ''
  }
}

export function leadSourceFromUrl(value: string, earlierCampaign = ''): string {
  try {
    const rawPath = value.match(/^https?:\/\/[^/?#]+([^?#]*)/i)?.[1] ?? ''
    if (rawPath.includes('%')) return ''
    const url = new URL(value)
    if (!['http:', 'https:'].includes(url.protocol)) return ''
    const path = url.pathname
    if (!publicPath.test(path) || /(?:^|\/)\.{1,2}(?:\/|$)/.test(path) || reservedPath.test(path) || path.length > 255) return ''
    const campaign = new URLSearchParams(safeCampaign(url.searchParams) || safeCampaign(new URLSearchParams(earlierCampaign)))
    let source = path
    for (const [key, code] of campaign) {
      const next = `${source}${source.includes('?') ? '&' : '?'}${key}=${code}`
      if (next.length <= 255) source = next
    }
    return source
  } catch {
    return ''
  }
}

/**
 * A visitor who refused cookies keeps no ad click id: it is dropped from a campaign query or a lead source address.
 * utm_* names the campaign, not the person, and stays. Before a choice is made nothing changes.
 */
export function withoutRefusedClickIds(value: string, consent: string): string {
  if (consent !== 'denied' || !value) return value
  const isAddress = value.startsWith('/')
  const mark = value.indexOf('?')
  if (isAddress && mark < 0) return value
  const params = new URLSearchParams(isAddress ? value.slice(mark + 1) : value)
  for (const key of clickIds) params.delete(key)
  const query = params.toString()
  if (!isAddress) return query
  return query ? `${value.slice(0, mark)}?${query}` : value.slice(0, mark)
}

const orderCampaignKeys = ['utm_source', 'utm_medium', 'utm_campaign'] as const

/**
 * The campaign kept with an order: utm_source, utm_medium and utm_campaign only, never an ad click id, and only for
 * a visitor who agreed to cookies. Laravel checks the same rules again.
 */
export function orderCampaign(query: string, consent: string): string {
  if (consent !== 'granted') return ''
  const params = new URLSearchParams(query)
  const kept = new URLSearchParams()
  for (const key of orderCampaignKeys) {
    const value = params.get(key)
    if (value && campaignCode.test(value)) kept.set(key, value)
  }
  return kept.toString()
}

/** The visitor's cookie choice as the notice stored it ('granted', 'denied' or ''). */
export function storedConsent(storage: string | null, cookie: string): string {
  const value = storage || cookie.match(/(?:^|; )pts_consent=([^;]*)/)?.[1] || ''
  return value === 'granted' || value === 'denied' ? value : ''
}

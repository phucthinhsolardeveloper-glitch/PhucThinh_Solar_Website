import { LEAD_CAMPAIGN_DAYS, LEAD_CAMPAIGN_KEY, storedConsent, withoutRefusedClickIds } from '#shared/lead-source'

/** The visitor's cookie choice on this device. */
export function deviceConsent(): string {
  let storage: string | null = null
  try { storage = localStorage.getItem('pts-consent') } catch { /* Storage can be unavailable. */ }
  return storedConsent(storage, document.cookie)
}

/** Removes ad click ids saved before the visitor refused cookies. */
export function forgetRefusedClickIds(): void {
  const consent = deviceConsent()
  if (consent !== 'denied') return
  try {
    const saved = JSON.parse(localStorage.getItem(LEAD_CAMPAIGN_KEY) || 'null') as { campaign?: unknown; at?: unknown } | null
    if (!saved || typeof saved.campaign !== 'string') return
    const campaign = withoutRefusedClickIds(saved.campaign, consent)
    if (campaign === saved.campaign) return
    if (campaign) localStorage.setItem(LEAD_CAMPAIGN_KEY, JSON.stringify({ campaign, at: saved.at }))
    else localStorage.removeItem(LEAD_CAMPAIGN_KEY)
  } catch { /* Storage can be unavailable. */ }
}

/** The remembered campaign, or '' when none or older than LEAD_CAMPAIGN_DAYS. */
export function rememberedLeadCampaign(): string {
  try {
    const saved = JSON.parse(localStorage.getItem(LEAD_CAMPAIGN_KEY) || 'null') as { campaign?: unknown; at?: unknown } | null
    if (!saved || typeof saved.campaign !== 'string' || typeof saved.at !== 'number') return ''
    return Date.now() - saved.at <= LEAD_CAMPAIGN_DAYS * 86_400_000 ? withoutRefusedClickIds(saved.campaign, deviceConsent()) : ''
  } catch {
    return ''
  }
}

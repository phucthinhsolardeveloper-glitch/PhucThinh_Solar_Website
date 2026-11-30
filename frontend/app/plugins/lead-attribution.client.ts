import { LEAD_CAMPAIGN_KEY, leadCampaignFromUrl, withoutRefusedClickIds } from '#shared/lead-source'
import { deviceConsent, forgetRefusedClickIds } from '~/utils/leadCampaign'

// Keeps the latest campaign / ad click (gclid, gbraid, wbraid, fbclid, utm_*) for 30 days on this device, so a
// consultation sent days later still says which ad brought the visitor. Read back by useLeadForm. A visitor who
// refused cookies keeps the utm_* names only.
export default defineNuxtPlugin((nuxtApp) => {
  const capture = () => {
    forgetRefusedClickIds()
    const campaign = withoutRefusedClickIds(leadCampaignFromUrl(window.location.href), deviceConsent())
    if (!campaign) return
    try { localStorage.setItem(LEAD_CAMPAIGN_KEY, JSON.stringify({ campaign, at: Date.now() })) } catch { /* Storage can be unavailable. */ }
  }

  capture()
  nuxtApp.hook('page:finish', capture)
})

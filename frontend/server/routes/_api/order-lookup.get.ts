import { isPublicOrderLookupStatus } from '../../../shared/contracts/public-order-lookup'
import { fetchBackendPayload, requireGet } from '../../utils/backend-api'

export default defineEventHandler(async (event) => {
  requireGet(event)
  if (Object.keys(getQuery(event)).length) throw createError({ statusCode: 400, statusMessage: 'Bad Query' })
  const payload = await fetchBackendPayload(event, {
    endpoint: '/api/v1/order-lookup',
    validate: isPublicOrderLookupStatus,
    invalidMessage: 'Invalid order lookup contract',
    unavailableMessage: 'order lookup unavailable',
  })
  setHeader(event, 'Cache-Control', 'private, no-store')
  return payload
})

import type { TFunction } from 'i18next'
import { describe, expect, it } from 'vitest'

import { requestCreateSuccessMessage } from '@/features/request-management/request-create-success'

/** User request 2026-12-01: the toast names the open opportunity that took the offers. */

const t = ((key: string, options?: Record<string, unknown>) =>
  options ? `${key} ${JSON.stringify(options)}` : key) as unknown as TFunction

describe('requestCreateSuccessMessage', () => {
  it('reports a single created request', () => {
    expect(requestCreateSuccessMessage(t, { id: 7, created_quote_ids: [7] })).toBe('requestManagement.form.create.success')
  })

  it('reports one request per parent category', () => {
    expect(requestCreateSuccessMessage(t, { id: 7, created_quote_ids: [7, 8] })).toBe(
      'requestManagement.form.create.successPerRoot {"count":2}',
    )
  })

  it('names the open opportunity the request was added to', () => {
    expect(
      requestCreateSuccessMessage(t, { id: 7, created_quote_ids: [7], attached_opportunity: { id: 3, name: 'OPP_3' } }),
    ).toBe('requestManagement.form.create.successAttached {"name":"OPP_3"}')
  })

  it('names the open opportunity when several requests were added to it', () => {
    expect(
      requestCreateSuccessMessage(t, { id: 7, created_quote_ids: [7, 8], attached_opportunity: { id: 3, name: 'OPP_3' } }),
    ).toBe('requestManagement.form.create.successAttachedPerRoot {"count":2,"name":"OPP_3"}')
  })

  it('falls back to the created id when the response lists no ids', () => {
    expect(requestCreateSuccessMessage(t, { id: 7, attached_opportunity: null })).toBe('requestManagement.form.create.success')
  })
})

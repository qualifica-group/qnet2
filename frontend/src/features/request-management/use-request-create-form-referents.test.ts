// @vitest-environment jsdom
import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import { act } from '@testing-library/react'
import i18n from '@/i18n'
import {
  COMPLETE_ROW,
  TEST_SOURCE_ID,
  completeIdentity,
  renderCreateForm,
} from '@/features/request-management/request-create-form-harness'
import type { ContactDraft } from '@/features/personal-data/types'

/**
 * Support request 2026-12-16: the new client can be born linked to existing
 * referents (`client_referent_ids`), so the phone it shares with its own
 * contact person passes the server's identity gate. The key belongs to the
 * new-client branch only, like the other `client_*` blocks (D-2).
 */

const PHONE_CONTACT: ContactDraft = {
  _key: 'phone-1',
  type: 'phone',
  value: '3331234567',
  label: null,
  is_primary: true,
}

const createRequestMock = vi.fn()
vi.mock('@/features/request-management/api', () => ({
  fetchRequestFormContext: () => Promise.resolve({ applicable_attributes: [], attribute_layout: null }),
  createRequest: (...args: unknown[]) => createRequestMock(...args),
}))

beforeAll(async () => {
  await i18n.changeLanguage('en')
})

beforeEach(() => {
  createRequestMock.mockReset()
  createRequestMock.mockResolvedValue({ id: 60 })
})

describe('useRequestCreateForm — new client referents', () => {
  it('sends client_referent_ids with a new client, and omits the key while none is picked', async () => {
    const { result } = renderCreateForm(vi.fn())

    act(() => {
      result.current.setIdentityDraft(completeIdentity())
      result.current.setContactsDraft([PHONE_CONTACT])
      result.current.form.setValue('product_lines', [COMPLETE_ROW])
      result.current.form.setValue('source_id', TEST_SOURCE_ID)
    })
    await act(async () => {
      await result.current.onSubmit()
    })

    expect(createRequestMock.mock.calls[0][0]).not.toHaveProperty('client_referent_ids')

    act(() => {
      result.current.form.setValue('client_referent_ids', [9, 4])
    })
    await act(async () => {
      await result.current.onSubmit()
    })

    expect(createRequestMock.mock.calls[1][0]).toMatchObject({ client_referent_ids: [9, 4] })
  })

  it('drops the referents when an existing registry is picked (D-2)', async () => {
    const { result } = renderCreateForm(vi.fn())

    act(() => {
      result.current.form.setValue('client_referent_ids', [9])
      result.current.form.setValue('registry_id', 10)
      result.current.form.setValue('product_lines', [COMPLETE_ROW])
      result.current.form.setValue('source_id', TEST_SOURCE_ID)
    })
    await act(async () => {
      await result.current.onSubmit()
    })

    expect(createRequestMock.mock.calls[0][0]).not.toHaveProperty('client_referent_ids')
  })

  it('collects a client_referent_ids 422 into the client banner', async () => {
    createRequestMock.mockRejectedValue({
      isAxiosError: true,
      response: { status: 422, data: { errors: { 'client_referent_ids.0': ['The selected referent is invalid.'] } } },
    })
    const { result } = renderCreateForm(vi.fn())

    act(() => {
      result.current.setIdentityDraft(completeIdentity())
      result.current.setContactsDraft([PHONE_CONTACT])
      result.current.form.setValue('client_referent_ids', [999])
      result.current.form.setValue('product_lines', [COMPLETE_ROW])
      result.current.form.setValue('source_id', TEST_SOURCE_ID)
    })
    await act(async () => {
      await result.current.onSubmit()
    })

    expect(result.current.clientBlockError).toBe('The selected referent is invalid.')
  })
})

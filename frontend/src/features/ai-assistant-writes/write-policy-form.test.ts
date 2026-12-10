import { describe, expect, it } from 'vitest'
import {
  type WritePolicy,
  policyToForm,
  validateWritePolicyForm,
} from '@/features/ai-assistant-writes/write-policy-form'

const POLICY: WritePolicy = {
  soglia: { creazione: 10, modifica: 10, eliminazione: 10 },
  finestra_ms: 300000,
  gruppo_massimo: 50,
  limite_ora: { creazione: 100, modifica: 100, eliminazione: 10 },
  limite_giorno: { creazione: 300, modifica: 300, eliminazione: 30 },
}

describe('write policy form', () => {
  it('shows the window in minutes and gives back the contract in milliseconds', () => {
    const form = policyToForm(POLICY)
    expect(form.window_minutes).toBe('5')

    const result = validateWritePolicyForm(form, POLICY)
    expect(result.ok).toBe(true)
    expect(result.ok && result.policy).toEqual(POLICY)
  })

  it('refuses a value above its ceiling and names the field', () => {
    const form = { ...policyToForm(POLICY), max_group: '51', hour_limit_delete: '11' }

    const result = validateWritePolicyForm(form, POLICY)

    expect(result).toEqual({ ok: false, errors: { max_group: 'above_ceiling', hour_limit_delete: 'above_ceiling' } })
  })

  it('refuses blank, decimal, negative and out-of-interval values as invalid', () => {
    const form = {
      ...policyToForm(POLICY),
      threshold_create: '',
      threshold_modify: '1.5',
      threshold_delete: '-1',
      window_minutes: '0',
      max_group: '0',
    }

    const result = validateWritePolicyForm(form, null)

    expect(result).toEqual({
      ok: false,
      errors: {
        threshold_create: 'invalid',
        threshold_modify: 'invalid',
        threshold_delete: 'invalid',
        window_minutes: 'invalid',
        max_group: 'invalid',
      },
    })
  })

  it('refuses a window above one hour even when the ceilings are unknown', () => {
    const result = validateWritePolicyForm({ ...policyToForm(POLICY), window_minutes: '61' }, null)
    expect(result).toEqual({ ok: false, errors: { window_minutes: 'invalid' } })
  })

  it('accepts a value above what would be a ceiling when the ceilings are unknown', () => {
    const result = validateWritePolicyForm({ ...policyToForm(POLICY), max_group: '500' }, null)
    expect(result.ok).toBe(true)
  })

  it('accepts zero thresholds: confirmation for every action', () => {
    const result = validateWritePolicyForm({ ...policyToForm(POLICY), threshold_create: '0' }, POLICY)
    expect(result.ok && result.policy.soglia.creazione).toBe(0)
  })

  it('accepts a window that is not a whole number of minutes, as long as it is whole milliseconds', () => {
    const policy = { ...POLICY, finestra_ms: 90000 }
    const form = policyToForm(policy)

    expect(form.window_minutes).toBe('1.5')
    const result = validateWritePolicyForm(form, null)
    expect(result.ok && result.policy.finestra_ms).toBe(90000)
    expect(validateWritePolicyForm({ ...form, window_minutes: '1.0000001' }, null).ok).toBe(false)
  })

  it('accepts the large limits the backend accepts, up to a safe integer', () => {
    const form = { ...policyToForm(POLICY), day_limit_create: '1000000000' }

    const result = validateWritePolicyForm(form, null)

    expect(result.ok && result.policy.limite_giorno.creazione).toBe(1_000_000_000)
    expect(validateWritePolicyForm({ ...form, day_limit_create: '9999999999999999' }, null).ok).toBe(false)
  })
})

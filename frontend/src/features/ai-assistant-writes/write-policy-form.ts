import { z } from 'zod'
import type { TFunction } from 'i18next'

/**
 * The write policy of the assistant (spec 0456, ADR 0030) as the backend and the connector exchange it:
 * the object of the frozen contract, Italian keys, integers. The form works on strings in the units the
 * person reads (window in minutes) and gives back the contract.
 */
export const WRITE_CLASSES = ['creazione', 'modifica', 'eliminazione'] as const
export type WriteClass = (typeof WRITE_CLASSES)[number]
type PerClass = Record<WriteClass, number>

export interface WritePolicy {
  soglia: PerClass
  finestra_ms: number
  gruppo_massimo: number
  limite_ora: PerClass
  limite_giorno: PerClass
}

/** What the page reads: the saved policy and the ceilings of the connector (null with a fixed reason when unknown). */
export interface WritePolicyView {
  policy: WritePolicy
  ceilings: WritePolicy | null
  ceilings_reason: string | null
}

const EMPTY_PER_CLASS: PerClass = { creazione: 0, modifica: 0, eliminazione: 0 }
const EMPTY_POLICY: WritePolicy = {
  soglia: EMPTY_PER_CLASS,
  finestra_ms: 0,
  gruppo_massimo: 0,
  limite_ora: EMPTY_PER_CLASS,
  limite_giorno: EMPTY_PER_CLASS,
}

export const WINDOW_MIN_MS = 60_000
export const WINDOW_MAX_MS = 3_600_000
const MS_PER_MINUTE = 60_000

const CLASS_SUFFIX: Record<WriteClass, string> = { creazione: 'create', modifica: 'modify', eliminazione: 'delete' }
const GROUPS = [
  ['soglia', 'threshold'],
  ['limite_ora', 'hour_limit'],
  ['limite_giorno', 'day_limit'],
] as const

export type WritePolicyField =
  | 'window_minutes'
  | 'max_group'
  | `${(typeof GROUPS)[number][1]}_${(typeof CLASS_SUFFIX)[WriteClass]}`

export type WritePolicyFormValues = Record<WritePolicyField, string>
export type WritePolicyFieldError = 'invalid' | 'above_ceiling'
export type WritePolicyValidation =
  | { ok: true; policy: WritePolicy }
  | { ok: false; errors: Partial<Record<WritePolicyField, WritePolicyFieldError>> }

export function policyToForm(policy: WritePolicy): WritePolicyFormValues {
  const values: Record<string, string> = {
    window_minutes: String(policy.finestra_ms / MS_PER_MINUTE),
    max_group: String(policy.gruppo_massimo),
  }
  for (const [key, prefix] of GROUPS) {
    for (const writeClass of WRITE_CLASSES) {
      values[`${prefix}_${CLASS_SUFFIX[writeClass]}`] = String(policy[key][writeClass])
    }
  }
  return values as WritePolicyFormValues
}

/** An integer of digits only: blank, decimals, signs and exponents are not numbers here. */
function toInteger(text: string): number | null {
  return /^\d{1,9}$/.test(text.trim()) ? Number(text.trim()) : null
}

/**
 * Checks the intervals of the contract and, when the ceilings are known, that no value goes above them.
 * With unknown ceilings the values are only checked against their intervals: the connector reduces the rest.
 */
export function validateWritePolicyForm(
  form: WritePolicyFormValues,
  ceilings: WritePolicy | null,
): WritePolicyValidation {
  const errors: Partial<Record<WritePolicyField, WritePolicyFieldError>> = {}
  const read = (field: WritePolicyField, min: number, max: number, ceiling: number | null, unit = 1): number => {
    const value = toInteger(form[field])
    if (value === null || value * unit < min || value * unit > max) {
      errors[field] = 'invalid'
      return 0
    }
    if (ceiling !== null && value * unit > ceiling) {
      errors[field] = 'above_ceiling'
    }
    return value * unit
  }

  const window = read('window_minutes', WINDOW_MIN_MS, WINDOW_MAX_MS, ceilings?.finestra_ms ?? null, MS_PER_MINUTE)
  const group = read('max_group', 1, Number.MAX_SAFE_INTEGER, ceilings?.gruppo_massimo ?? null)
  const perClass = {} as Record<(typeof GROUPS)[number][0], PerClass>
  for (const [key, prefix] of GROUPS) {
    perClass[key] = {} as PerClass
    for (const writeClass of WRITE_CLASSES) {
      const field = `${prefix}_${CLASS_SUFFIX[writeClass]}` as WritePolicyField
      perClass[key][writeClass] = read(field, 0, Number.MAX_SAFE_INTEGER, ceilings?.[key][writeClass] ?? null)
    }
  }

  return Object.keys(errors).length > 0
    ? { ok: false, errors }
    : { ok: true, policy: { ...perClass, finestra_ms: window, gruppo_massimo: group } }
}

/** Zod schema over the form strings: the checks of `validateWritePolicyForm`, one error per field with the fixed text of its kind. `t` is bound to `aiAssistantWrites`. */
export function buildWritePolicySchema(ceilings: WritePolicy | null, t: TFunction) {
  const fields = Object.keys(policyToForm(EMPTY_POLICY)) as WritePolicyField[]
  const shape = Object.fromEntries(fields.map((field) => [field, z.string()])) as Record<WritePolicyField, z.ZodString>

  return z.object(shape).superRefine((values, context) => {
    const result = validateWritePolicyForm(values, ceilings)
    if (result.ok) return
    for (const [field, code] of Object.entries(result.errors)) {
      context.addIssue({ code: 'custom', path: [field], message: t(`section.errors.${code}`) })
    }
  })
}

import type { OperatingParameter, OperatingParameterChanges } from '@/features/ai-assistant-advanced/contracts'

/** The number a draft stands for, or null when it is not a whole number (for an int) inside the range. */
export function parseParameterDraft(parameter: OperatingParameter, text: string): number | null {
  const number = Number(text.trim().replace(',', '.'))
  const fits = Number.isFinite(number) && number >= parameter.min && number <= parameter.max
  return fits && (parameter.type === 'float' || Number.isInteger(number)) ? number : null
}

/**
 * What the form sends: only the fields whose value changed. A cleared field, or one typed equal to the
 * default, goes back as null (restore the default); a field that does not fit its range is listed in `invalid`.
 */
export function buildChanges(
  parameters: OperatingParameter[],
  drafts: Record<string, string>,
): { changes: OperatingParameterChanges; invalid: string[] } {
  const changes: OperatingParameterChanges = {}
  const invalid: string[] = []

  for (const parameter of parameters) {
    const draft = drafts[parameter.name]
    if (draft === undefined) continue

    const value = draft.trim() === '' ? parameter.default : parseParameterDraft(parameter, draft)
    if (value === null) invalid.push(parameter.name)
    else if (value !== parameter.value) changes[parameter.name] = value === parameter.default ? null : value
  }

  return invalid.length > 0 ? { changes: {}, invalid } : { changes, invalid }
}

import type { ModelDescriptor } from '@/features/ai-assistant-settings/contracts'

/** Explicit choice to reason no more; offered only when the model does not require reasoning. */
export const NO_REASONING = 'none'

type ReasoningModel = Pick<ModelDescriptor, 'reasoning_levels' | 'reasoning_default' | 'reasoning_required'>

/** Same rule as `AiReasoningLevel` on the server: the levels of the model, plus "none" unless mandatory. */
export function allowedReasoningLevels(model: ReasoningModel): string[] {
  const levels = model.reasoning_levels.filter((level) => level !== NO_REASONING)
  if (levels.length === 0) return []
  return model.reasoning_required ? levels : [...levels, NO_REASONING]
}

export function defaultReasoningLevel(model: ReasoningModel): string | null {
  const allowed = allowedReasoningLevels(model)
  if (model.reasoning_default !== null && allowed.includes(model.reasoning_default)) return model.reasoning_default
  return model.reasoning_required ? (allowed[0] ?? null) : null
}

/** A saved level kept only when the (new) model allows it. */
export function sanitizeReasoningLevel(model: ReasoningModel, saved: string | null): string | null {
  return saved !== null && allowedReasoningLevels(model).includes(saved) ? saved : null
}

/** What the selector shows: the saved level if allowed, else the default of the model. */
export function resolveReasoningLevel(model: ReasoningModel, saved: string | null): string | null {
  return sanitizeReasoningLevel(model, saved) ?? defaultReasoningLevel(model)
}

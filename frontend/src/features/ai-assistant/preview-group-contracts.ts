import type { AiPreview } from '@/features/ai-assistant/types'

/**
 * What became of one action of a group preview (ADR 0030): `sent` is a write that went through,
 * `uncertain` one whose answer was lost, `not_sent` every other way out, with the connector code of the reason.
 */
export type AiPreviewActionState = 'sent' | 'not_sent' | 'uncertain'

export interface AiPreviewAction {
  /** Position in the group, from 1, in the order of the preview. */
  number: number
  state: AiPreviewActionState
  /** Connector code of the reason when the action did not start; never shown as it is. */
  code: string | null
}

/** A preview as the turn stores it; `actions` is set only after a group was confirmed. */
export interface AiGroupPreview extends AiPreview {
  actions?: AiPreviewAction[]
}

/** Connector codes that have their own fixed text in `aiAssistantWrites:reasons`; any other gets `other`. */
export const AI_PREVIEW_REASON_CODES = [
  'limite_orario',
  'limite_giornaliero',
  'record_cambiato',
  'anteprima_scaduta',
  'anteprima_sostituita',
  'gruppo_interrotto',
] as const

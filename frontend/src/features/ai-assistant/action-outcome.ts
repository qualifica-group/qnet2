import type { AiPreview, AiPreviewActionState } from '@/features/ai-assistant/types'

/** What can be said of one action once the preview is no longer open. */
export type AiActionOutcomeKind = AiPreviewActionState | 'cancelled' | 'expired'
export interface AiActionOutcomeData {
  kind: AiActionOutcomeKind
  /** Connector code of the reason when the action was not written; never shown as it is. */
  code: string | null
}
/**
 * The outcome of action `number` of a closed preview: the one the connector reported for it (group) or,
 * without a list, the one of the whole preview. `null` while the preview is open or waits for its outcome.
 */
export function actionOutcome(preview: AiPreview, number: number): AiActionOutcomeData | null {
  const listed = preview.actions?.find((action) => action.number === number)
  if (listed) {
    return { kind: listed.state, code: listed.code }
  }
  switch (preview.outcome) {
    case 'succeeded':
      return { kind: 'sent', code: null }
    case 'rejected':
      return { kind: 'not_sent', code: null }
    case 'stale':
      return { kind: 'not_sent', code: 'record_cambiato' }
    case 'restricted':
      return { kind: 'not_sent', code: 'operativita_limitata' }
    case 'uncertain':
      return { kind: 'uncertain', code: null }
    case 'cancelled':
      return { kind: 'cancelled', code: null }
    case 'expired':
      return { kind: 'expired', code: null }
    default:
      return null
  }
}

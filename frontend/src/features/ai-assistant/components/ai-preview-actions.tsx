import { useTranslation } from 'react-i18next'
import { AI_PREVIEW_REASON_CODES } from '@/features/ai-assistant/preview-group-contracts'
import type { AiPreview, AiPreviewAction, AiPreviewActionState } from '@/features/ai-assistant/types'

const KNOWN_REASONS: readonly string[] = AI_PREVIEW_REASON_CODES
/** What can be said of one action once the preview is no longer open. */
export type AiActionOutcomeKind = AiPreviewActionState | 'cancelled' | 'expired'
export interface AiActionOutcomeData {
  kind: AiActionOutcomeKind
  /** Connector code of the reason when the action was not written; never shown as it is. */
  code: string | null
}
const KIND_CLASS: Record<AiActionOutcomeKind, string> = {
  sent: 'text-foreground',
  not_sent: 'text-destructive',
  uncertain: 'text-muted-foreground',
  cancelled: 'text-muted-foreground',
  expired: 'text-muted-foreground',
}

function reasonKey(outcome: AiActionOutcomeData): string | null {
  if (outcome.kind !== 'not_sent') {
    return null
  }
  return outcome.code !== null && KNOWN_REASONS.includes(outcome.code) ? outcome.code : 'other'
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

/** The label of an outcome and, for an action not written, the fixed text of its reason. */
export function ActionOutcome({ outcome }: { outcome: AiActionOutcomeData }) {
  const { t } = useTranslation('aiAssistantWrites')
  const reason = reasonKey(outcome)
  return (
    <>
      <span className={KIND_CLASS[outcome.kind]}>
        {t(`group.state.${outcome.kind}`)}
      </span>
      {reason ? <span className="text-muted-foreground">{t(`reasons.${reason}`)}</span> : null}
    </>
  )
}

interface Props {
  actions: readonly AiPreviewAction[]
  /** False when each action already shows its own outcome next to its values. */
  withList?: boolean
}

/**
 * The outcome of a confirmed group, action by action (ADR 0030): written, not written with the
 * reason, or unknown. The reason is always a fixed text chosen by the connector code; a code outside
 * the known list never reaches the screen. An uncertain action has no reason: its hint is the one below.
 */
export function AiPreviewActions({ actions, withList = true }: Props) {
  const { t } = useTranslation('aiAssistantWrites')
  if (actions.length === 0) {
    return null
  }
  const sent = actions.filter((action) => action.state === 'sent').length
  const hasUncertain = actions.some((action) => action.state === 'uncertain')

  return (
    <div className="flex flex-col gap-1.5">
      <p role="status" className="font-medium text-foreground">
        {t('group.summary', { sent, total: actions.length })}
      </p>
      {withList ? (
        <ol aria-label={t('group.label')} className="flex flex-col gap-1">
          {actions.map((action) => (
            <li key={action.number} className="flex flex-col">
              <span className="font-medium">{t('group.action', { number: action.number })}</span>
              <ActionOutcome outcome={{ kind: action.state, code: action.code }} />
            </li>
          ))}
        </ol>
      ) : null}
      {hasUncertain ? <p className="text-muted-foreground">{t('group.uncertainHint')}</p> : null}
    </div>
  )
}

import { useTranslation } from 'react-i18next'
import { AI_PREVIEW_REASON_CODES } from '@/features/ai-assistant/preview-group-contracts'
import type { AiPreviewAction, AiPreviewActionState } from '@/features/ai-assistant/types'

const KNOWN_REASONS: readonly string[] = AI_PREVIEW_REASON_CODES
const STATE_CLASS: Record<AiPreviewActionState, string> = {
  sent: 'text-foreground',
  not_sent: 'text-destructive',
  uncertain: 'text-muted-foreground',
}

function reasonKey(action: AiPreviewAction): string | null {
  if (action.state === 'sent') {
    return null
  }
  return action.code !== null && KNOWN_REASONS.includes(action.code) ? action.code : 'other'
}

/**
 * The outcome of a confirmed group, action by action (ADR 0030): started, not started with the
 * reason, or unknown. The reason is always a fixed text chosen by the connector code; a code outside
 * the known list never reaches the screen. An uncertain action has no reason: its hint is the one below.
 */
export function AiPreviewActions({ actions }: { actions: readonly AiPreviewAction[] }) {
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
      <ol aria-label={t('group.label')} className="flex flex-col gap-1">
        {actions.map((action) => {
          const reason = action.state === 'not_sent' ? reasonKey(action) : null
          return (
            <li key={action.number} className="flex flex-col">
              <span className={STATE_CLASS[action.state]}>
                {t('group.action', { number: action.number })}: {t(`group.state.${action.state}`)}
              </span>
              {reason ? <span className="text-muted-foreground">{t(`reasons.${reason}`)}</span> : null}
            </li>
          )
        })}
      </ol>
      {hasUncertain ? <p className="text-muted-foreground">{t('group.uncertainHint')}</p> : null}
    </div>
  )
}

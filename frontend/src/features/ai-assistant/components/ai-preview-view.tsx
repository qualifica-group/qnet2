import { useTranslation } from 'react-i18next'
import { actionOutcome } from '@/features/ai-assistant/action-outcome'
import { ActionOutcome } from '@/features/ai-assistant/components/ai-preview-actions'
import type { AiPreview, AiPreviewView } from '@/features/ai-assistant/types'

interface Props {
  view: AiPreviewView
  preview: AiPreview
}

/**
 * The write as the person reads it (D3, D4): per action its title and the values that will be written,
 * then its outcome once the preview is closed; the consequences common to the actions once at the end.
 * Everything comes from the structured view of the connector and is shown as text (no HTML, no links).
 */
export function AiPreviewBody({ view, preview }: Props) {
  const { t } = useTranslation()
  const total = view.actions.length
  const isOpen = preview.state === 'open'

  return (
    <div className="flex flex-col gap-2">
      {isOpen && total > 1 ? <p>{t('aiAssistant.preview.groupLead', { count: total })}</p> : null}
      {view.warnings.map((warning) => (
        <p key={warning}>{warning}</p>
      ))}
      {view.actions.map((action, index) => {
        const number = index + 1
        const outcome = actionOutcome(preview, number)
        const heading = total > 1 ? t('aiAssistant.preview.actionHeading', { number, total, title: action.title }) : action.title
        return (
          <section key={number} aria-label={heading} className="flex flex-col gap-1">
            <p className="font-semibold">{heading}</p>
            {outcome ? (
              <p className="flex flex-col font-medium">
                <ActionOutcome outcome={outcome} />
              </p>
            ) : null}
            {action.rows.length > 0 ? (
              <table className="w-full text-left">
                <tbody>
                  {action.rows.map((row, at) => (
                    <tr key={`${at}-${row.label}`} className="border-t border-border">
                      <th scope="row" className="w-2/5 py-0.5 pr-2 align-top font-medium text-muted-foreground">
                        {row.label}
                      </th>
                      <td className="py-0.5 whitespace-pre-line break-words [overflow-wrap:anywhere]">{row.value}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            ) : null}
          </section>
        )
      })}
      {view.consequences.map((text) => (
        <p key={text}>{t('aiAssistant.preview.consequences', { text })}</p>
      ))}
      {isOpen && view.blocked_reason ? <p className="font-medium">{view.blocked_reason}</p> : null}
    </div>
  )
}

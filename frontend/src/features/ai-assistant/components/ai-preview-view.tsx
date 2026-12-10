import { useTranslation } from 'react-i18next'
import { actionOutcome } from '@/features/ai-assistant/action-outcome'
import { ActionOutcome } from '@/features/ai-assistant/components/ai-preview-actions'
import { AiMarkdown } from '@/features/ai-assistant/components/ai-markdown'
import type { AiPreview, AiPreviewView } from '@/features/ai-assistant/types'

interface Props {
  view: AiPreviewView
  preview: AiPreview
}

/**
 * The write as the person reads it (D3, D4): per action its title and the values that will be written,
 * then its outcome once the preview is closed; the consequences common to the actions once at the end.
 * Everything comes from the connector Markdown through `AiMarkdown` (no raw HTML, no links).
 */
export function AiPreviewBody({ view, preview }: Props) {
  const { t } = useTranslation()
  const total = view.actions.length
  const isOpen = preview.state === 'open'

  return (
    <div className="flex flex-col gap-2">
      {isOpen && total > 1 ? <p>{t('aiAssistant.preview.groupLead', { count: total })}</p> : null}
      {view.notes.map((note) => (
        <AiMarkdown key={note} content={note} />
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
            {action.table ? <AiMarkdown content={action.table} /> : null}
            {action.consequences ? <p>{t('aiAssistant.preview.consequences', { text: action.consequences })}</p> : null}
          </section>
        )
      })}
      {view.consequences ? <p>{t('aiAssistant.preview.consequences', { text: view.consequences })}</p> : null}
    </div>
  )
}

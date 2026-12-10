import { useTranslation } from 'react-i18next'
import type { AiSheetTruncation } from '@/features/ai-assistant/types'

/** Tells the person what the assistant did not read of a spreadsheet (ticket 20): the rows past the maximum and the sheets after the first. */
export function AiSheetTruncationNotice({ info }: { info: AiSheetTruncation }) {
  const { t } = useTranslation('aiAssistantAttachments')
  const hasOtherSheets = (info.other_sheets ?? 0) > 0
  if (!info.truncated && !hasOtherSheets) {
    return null
  }
  return (
    <div role="status" className="space-y-0.5 text-xs text-muted-foreground">
      {info.truncated ? <p>{t('truncated', { sheet: info.sheet, shown: info.rows_shown })}</p> : null}
      {hasOtherSheets ? <p>{t('otherSheets', { sheet: info.sheet })}</p> : null}
    </div>
  )
}

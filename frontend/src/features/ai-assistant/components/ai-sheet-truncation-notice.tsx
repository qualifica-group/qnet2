import { useTranslation } from 'react-i18next'
import type { AiSheetTruncation } from '@/features/ai-assistant/types'

const NAMES_SEPARATOR = ', '

/**
 * Tells the person what the assistant did not read of a spreadsheet (ticket 20): the sheets cut by the row limit
 * and the sheets the limit left out. A file saved when only the first sheet was read has no lists: the old texts apply.
 */
export function AiSheetTruncationNotice({ info }: { info: AiSheetTruncation }) {
  const { t } = useTranslation('aiAssistantAttachments')
  const cutSheets = info.truncated_sheets ?? []
  const unreadSheets = info.unread_sheets ?? []
  const isLegacy = info.unread_sheets === undefined
  const hasOtherSheets = (info.other_sheets ?? 0) > 0
  if (!info.truncated && !hasOtherSheets) {
    return null
  }
  return (
    <div role="status" className="space-y-0.5 text-xs text-muted-foreground">
      {info.truncated && cutSheets.length > 0 ? <p>{t('truncatedSheets', { sheets: cutSheets.join(NAMES_SEPARATOR), max: info.max_rows })}</p> : null}
      {info.truncated && cutSheets.length === 0 ? <p>{t('truncated', { sheet: info.sheet, shown: info.rows_shown })}</p> : null}
      {!isLegacy && unreadSheets.length > 0 ? <p>{t('unreadSheets', { sheets: unreadSheets.map((name) => `"${name}"`).join(NAMES_SEPARATOR), max: info.max_rows })}</p> : null}
      {isLegacy && hasOtherSheets ? <p>{t('otherSheets', { sheet: info.sheet })}</p> : null}
    </div>
  )
}

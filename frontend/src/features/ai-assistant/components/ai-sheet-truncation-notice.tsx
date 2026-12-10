import { useTranslation } from 'react-i18next'

export interface AiSheetTruncation {
  sheet: string
  rows_shown: number
  truncated: boolean
}

/** Tells the person that a sheet was read only in part (ticket 20); renders nothing when it was read whole. */
export function AiSheetTruncationNotice({ info }: { info: AiSheetTruncation }) {
  const { t } = useTranslation('aiAssistantAttachments')
  if (!info.truncated) {
    return null
  }
  return (
    <p role="status" className="text-xs text-muted-foreground">
      {t('truncated', { sheet: info.sheet, shown: info.rows_shown })}
    </p>
  )
}

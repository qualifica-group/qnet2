/* eslint-disable react-refresh/only-export-components -- renderer map module: cells are AG Grid render functions, not route/page components */
import { useTranslation } from 'react-i18next'
import type { ICellRendererParams } from 'ag-grid-community'
import { Badge } from '@/components/ui/badge'
import { DateTimeCell } from '@/features/table/cell-renderers'
import type { TableRendererMap } from '@/features/table/renderer-registry'

/**
 * Export name with the "New" badge (completed, never downloaded) and, for a
 * failed run, the reason in muted-destructive text. The message is also the
 * tooltip so a truncated one stays readable.
 */
function LabelCell({ value, data }: ICellRendererParams) {
  const { t } = useTranslation()
  const errorMessage = typeof data?.error_message === 'string' ? data.error_message : null

  return (
    <div className="flex h-full min-w-0 items-center gap-2">
      <span className="truncate">{String(value ?? '')}</span>
      {data?.is_new === true ? (
        <Badge variant="default" className="px-1.5 py-0 text-[10px]">
          {t('exportRuns.newBadge')}
        </Badge>
      ) : null}
      {errorMessage ? (
        <span className="truncate text-xs text-destructive" title={errorMessage}>
          {errorMessage}
        </span>
      ) : null}
    </div>
  )
}

/** Custom cells of the `export-runs` domain; status is a native badge column resolved by the generic table. */
export const exportRunColumnRenderers: TableRendererMap = {
  label: (params) => <LabelCell {...params} />,
  created_at: (params) => <DateTimeCell {...params} />,
  downloaded_at: (params) => <DateTimeCell {...params} />,
  expires_at: (params) => <DateTimeCell {...params} />,
}

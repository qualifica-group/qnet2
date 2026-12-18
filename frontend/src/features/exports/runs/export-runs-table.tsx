import { useCallback, useRef } from 'react'
import { useTranslation } from 'react-i18next'
import { Download, Trash2 } from 'lucide-react'
import { Button } from '@/components/ui/button'
import { PageHeader } from '@/components/page-header'
import { TableView, type TableViewHandle } from '@/features/table/table-view'
import type { RowActionHandler } from '@/features/table/row-actions'
import type { ActionIconMap } from '@/features/table/action-icon-map'
import type { TableActionDefinition, TableRow } from '@/features/table/types'
import { exportRunColumnRenderers } from '@/features/exports/runs/column-renderers'
import { useExportRunsActions } from '@/features/exports/runs/use-export-runs-actions'
import { useExportRunsAutoRefresh } from '@/features/exports/runs/use-export-runs-auto-refresh'

export const EXPORT_RUNS_DOMAIN = 'export-runs'

/** The `download` icon of `ExportRunsTableDefinition::actions()` (`trash` is a shared default); module-level for a stable identity. */
const EXPORT_RUNS_ACTION_ICONS: ActionIconMap = {
  download: Download,
}

/**
 * Thin adapter over the generic table for the actor's own export runs (spec
 * 0465 D-8), with the row actions of every other table: icon-only, the
 * standard confirmed delete (also on the selection), the row busy while it
 * runs. The grid reloads after every mutation and, while something is
 * generating, on the summary poll.
 */
export function ExportRunsTable() {
  const { t } = useTranslation()
  const tableRef = useRef<TableViewHandle>(null)
  const refreshGrid = useCallback(() => tableRef.current?.refresh(), [])

  const { download, remove, removeDownloaded, confirmRemoveDownloaded } = useExportRunsActions(refreshGrid)
  useExportRunsAutoRefresh(refreshGrid)

  const handleAction: RowActionHandler = useCallback(
    (action: TableActionDefinition, row: TableRow) => {
      const exportRunId = Number(row.id)
      if (action.key === 'download') {
        download.mutate({ id: exportRunId, original_filename: String(row.original_filename) })
      } else if (action.key === 'delete') {
        remove.mutate(exportRunId)
      }
    },
    [download, remove],
  )

  const isBusy = useCallback(
    (row: TableRow) =>
      (download.isPending && download.variables?.id === Number(row.id)) ||
      (remove.isPending && remove.variables === Number(row.id)),
    [download.isPending, download.variables, remove.isPending, remove.variables],
  )

  return (
    <div className="flex flex-1 flex-col gap-3">
      <PageHeader
        actions={
          <Button
            type="button"
            variant="secondary"
            size="sm"
            disabled={removeDownloaded.isPending}
            onClick={() => void confirmRemoveDownloaded()}
          >
            <Trash2 aria-hidden="true" />
            {t('exportRuns.deleteDownloaded')}
          </Button>
        }
      />

      <TableView
        ref={tableRef}
        domain={EXPORT_RUNS_DOMAIN}
        renderers={exportRunColumnRenderers}
        onAction={handleAction}
        iconMap={EXPORT_RUNS_ACTION_ICONS}
        isBusy={isBusy}
      />
    </div>
  )
}

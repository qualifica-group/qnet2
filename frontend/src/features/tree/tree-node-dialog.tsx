import { useMemo } from 'react'
import { useTranslation } from 'react-i18next'
import { AgGridReact } from 'ag-grid-react'
import { AG_GRID_LOCALE_EN, AG_GRID_LOCALE_IT } from '@ag-grid-community/locale'
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog'
import { Skeleton } from '@/components/ui/skeleton'
import { setupAgGrid } from '@/components/data-table/ag-grid-setup'
import { buildDataTableTheme } from '@/components/data-table/data-table-theme'
import { useUiScale } from '@/features/appearance/ui-scale-context'
import type { TreeRecord } from '@/features/tree/tree-api'
import type { TreeModule } from '@/features/tree/tree-config'
import { TREE_RECORD_OPEN_COLUMN, visibleRecordAmounts } from '@/features/tree/tree-record-columns'
import type { TreeRecordGridContext } from '@/features/tree/tree-record-open-cell'
import type { TreeRow } from '@/features/tree/tree-rows'

setupAgGrid()

/** The list fills most of the viewport, never below a usable height; the grid virtualizes the rows. */
const GRID_FRAME_CLASS = 'h-[60dvh] min-h-64 w-full overflow-hidden rounded-lg border border-border bg-card'

interface TreeNodeDialogProps {
  module: TreeModule
  node: TreeRow | null
  rows: TreeRecord[]
  isLoading: boolean
  isError: boolean
  onClose: () => void
  onOpenRecord: (id: number) => void
}

/** The popup of the records of one "Albero" node (specs 0445 D-15, 0447); the eye opens a record in the modal. */
export function TreeNodeDialog({ module, node, rows, isLoading, isError, onClose, onOpenRecord }: TreeNodeDialogProps) {
  const { t, i18n } = useTranslation()
  const { factor } = useUiScale()
  const texts = `tree.modules.${module.i18nKey}`
  const theme = useMemo(() => buildDataTableTheme(factor), [factor])
  const localeText = useMemo(() => (i18n.language.startsWith('it') ? AG_GRID_LOCALE_IT : AG_GRID_LOCALE_EN), [i18n.language])
  const columnDefs = useMemo(() => [TREE_RECORD_OPEN_COLUMN, ...visibleRecordAmounts(rows, module.recordColumns(t))], [module, rows, t])
  const context = useMemo<TreeRecordGridContext>(
    () => ({ onOpenRecord, openLabel: t(`${texts}.openRecord`), recordName: module.recordName }),
    [module.recordName, onOpenRecord, t, texts],
  )

  return (
    <Dialog open={node !== null} onOpenChange={(open) => (open ? undefined : onClose())}>
      <DialogContent size="xl">
        <DialogHeader>
          <DialogTitle>{t(`${texts}.recordsTitle`, { name: node?.label ?? '' })}</DialogTitle>
          <DialogDescription>{isLoading ? t('tree.records.loading') : t(`${texts}.recordsCount`, { count: rows.length })}</DialogDescription>
        </DialogHeader>

        {isError ? (
          <p role="alert" className="text-sm text-destructive">
            {t('tree.records.loadError')}
          </p>
        ) : isLoading ? (
          <Skeleton className="min-h-64 w-full" aria-label={t('tree.records.loading')} />
        ) : rows.length === 0 ? (
          <p className="text-sm text-muted-foreground">{t('tree.records.empty')}</p>
        ) : (
          <div className={GRID_FRAME_CLASS}>
            <AgGridReact<TreeRecord>
              rowData={rows}
              columnDefs={columnDefs}
              getRowId={({ data }) => String(data.id)}
              context={context}
              localeText={localeText}
              theme={theme}
              suppressContextMenu
              suppressCellFocus
            />
          </div>
        )}
      </DialogContent>
    </Dialog>
  )
}

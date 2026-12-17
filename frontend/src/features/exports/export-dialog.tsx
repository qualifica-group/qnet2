import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import type { GridApi } from 'ag-grid-community'
import { Download, FileSpreadsheet, FileText, Loader2 } from 'lucide-react'
import { cn } from '@/lib/utils'
import { Button } from '@/components/ui/button'
import {
  Sheet,
  SheetContent,
  SheetDescription,
  SheetHeader,
  SheetTitle,
} from '@/components/ui/sheet'
import { buildExportGridState } from '@/features/exports/build-export-grid-state'
import type { ExportState } from '@/features/exports/use-export'
import { ExportProgress } from '@/features/exports/export-progress'
import type { ExportFormat } from '@/features/exports/types'
import type { FilterRules, TableColumn, TableRow, WorkOrderTypeScope } from '@/features/table/types'
import type { AdvancedFilterValues } from '@/features/table/advanced-filters/types'

/** The two formats enabled by the backend (`config('exports.formats')`). */
const FORMATS: readonly ExportFormat[] = ['csv', 'xlsx']

const FORMAT_ICON: Record<ExportFormat, typeof FileText> = {
  csv: FileText,
  xlsx: FileSpreadsheet,
}

/** Narrow form: the sheet opens at this width until the user resizes it. */
const EXPORT_SHEET_DEFAULT_WIDTH = 448

const NO_ADVANCED_FILTERS: AdvancedFilterValues = {}

export interface ExportDialogProps {
  /**
   * The export flow (`useExport`), owned by the table so the export menu can
   * start a report of its own and follow it here (user request 2026-12-17).
   */
  exportState: ExportState
  open: boolean
  onOpenChange: (open: boolean) => void
  /** The live grid API, or null before the grid is ready. */
  gridApi: GridApi<TableRow> | null
  /** The domain's column catalog, for resolving each colId's i18n label. */
  columns: TableColumn[]
  /** The applied global search term (may be empty). */
  search: string
  /**
   * The applied advanced filters (spec 0032), forwarded into the create
   * payload so the file holds exactly the rows the grid shows.
   */
  advancedFilters?: AdvancedFilterValues
  /**
   * Active custom filter rules (spec 0158), forwarded verbatim into the
   * create payload — the backend applies them INSTEAD of `filterModel`/
   * `advancedFilters` so the export matches the grid exactly. Omitted/null ⇒
   * today's behavior, unchanged.
   */
  customFilterRules?: FilterRules | null
  /**
   * Row-set scope to one parent record (spec 0067 D-5, e.g. an Opportunity's
   * Quotes panel), forwarded verbatim into the create payload. Omitted/null
   * ⇒ today's unscoped export, unchanged.
   */
  opportunityId?: number | null
  /**
   * Row-set scope to one Contract's Offerta (spec 0095 D-8), forwarded
   * verbatim into the create payload. Omitted/null ⇒ today's unscoped
   * export, unchanged.
   */
  quoteId?: number | null
  /** Row-set scope to one Anagrafica (spec 0199); a no-op for every domain but `opportunities`, `quotes`, `work-orders`, `tasks`. */
  registryId?: number | null
  /** Row-set scope to one Referente (spec 0336); a no-op for every domain but `commission-configurations`. */
  referentId?: number | null
  /** Row-set scope to one work order type (spec 0359 D-2); a no-op for every domain but `work-orders`. */
  workOrderType?: WorkOrderTypeScope | null
  /** Row-set scope to one single-category tab: its rows and its `attr.*` columns. */
  productCategoryId?: number | null
  /** Row-set scope to one parent category's branch (spec 0439: a parent category menu page). */
  productCategoryBranchId?: number | null
}

/**
 * Generic per-table export wizard (spec 0014). Orchestration
 * (create/poll/download) lives in `useExport`; this component only captures
 * the format choice, shows a summary of the grid state that will be sent, and
 * routes to the progress/download step once a run exists. A report started
 * from the export menu skips the form and waits for its run.
 */
export function ExportDialog({
  exportState,
  open,
  onOpenChange,
  gridApi,
  columns,
  search,
  advancedFilters = NO_ADVANCED_FILTERS,
  customFilterRules,
  opportunityId,
  quoteId,
  registryId,
  referentId,
  workOrderType,
  productCategoryId,
  productCategoryBranchId,
}: ExportDialogProps) {
  const { t } = useTranslation()
  const [format, setFormat] = useState<ExportFormat>('csv')

  // Read on every render while open, never memoized: the dialog stays mounted
  // with the table, and column/sort/filter changes do not re-render it, so a
  // memo would freeze the grid state of the moment the grid became ready.
  const gridState =
    open && gridApi ? buildExportGridState({ gridApi, columns, search, t }) : null

  const handleOpenChange = (next: boolean) => {
    if (!next) {
      exportState.reset()
      setFormat('csv')
    }
    onOpenChange(next)
  }

  const handleExport = () => {
    if (!gridState) return
    exportState.create({
      format,
      columns: gridState.columns,
      sortModel: gridState.sortModel.length > 0 ? gridState.sortModel : undefined,
      filterModel:
        Object.keys(gridState.filterModel).length > 0 ? gridState.filterModel : undefined,
      search: gridState.search !== '' ? gridState.search : undefined,
      ...(Object.keys(advancedFilters).length > 0 ? { advancedFilters } : {}),
      ...(customFilterRules ? { customFilterRules } : {}),
      ...(opportunityId != null ? { opportunityId } : {}),
      ...(quoteId != null ? { quoteId } : {}),
      ...(registryId != null ? { registryId } : {}),
      ...(referentId != null ? { referentId } : {}),
      ...(workOrderType != null ? { work_order_type: workOrderType } : {}),
      ...(productCategoryId != null ? { productCategoryId } : {}),
      ...(productCategoryBranchId != null ? { productCategoryBranchId } : {}),
    })
  }

  const exportRun = exportState.exportRun

  return (
    <Sheet open={open} onOpenChange={handleOpenChange}>
      <SheetContent
        className="gap-0"
        defaultWidth={EXPORT_SHEET_DEFAULT_WIDTH}
        storageKey="sheet-width:exports"
      >
        <SheetHeader>
          <SheetTitle>{t('exports.title')}</SheetTitle>
          <SheetDescription>{t('exports.subtitle')}</SheetDescription>
        </SheetHeader>

        <div className="flex flex-1 flex-col gap-4 overflow-auto p-4">
          {exportRun ? (
            <ExportProgress
              exportRun={exportRun}
              onDownload={exportState.download}
              isDownloading={exportState.isDownloading}
              downloadError={exportState.downloadError}
              onClose={() => handleOpenChange(false)}
            />
          ) : exportState.isExternal ? (
            <ExternalExportStart
              isStarting={exportState.isCreating}
              error={exportState.createError}
              onClose={() => handleOpenChange(false)}
            />
          ) : (
            <>
              <div
                role="radiogroup"
                aria-label={t('exports.fields.format')}
                className="flex gap-2"
              >
                {FORMATS.map((value) => {
                  const Icon = FORMAT_ICON[value]
                  const selected = format === value
                  return (
                    <button
                      key={value}
                      type="button"
                      role="radio"
                      aria-checked={selected}
                      onClick={() => setFormat(value)}
                      className={cn(
                        // bg-card (white) lifts each option off the gray dialog
                        // surface (bg-background); a bare border blended tone-on-tone.
                        'flex flex-1 items-center justify-center gap-2 rounded-lg border bg-card px-3 py-2 text-sm font-medium transition-colors',
                        selected
                          ? 'border-primary ring-1 ring-primary/40 text-foreground'
                          : 'border-border text-muted-foreground hover:text-foreground hover:bg-muted/60',
                      )}
                    >
                      <Icon aria-hidden="true" className="size-4" />
                      {t(`exports.formats.${value}`)}
                    </button>
                  )
                })}
              </div>

              {gridState ? (
                <dl className="grid grid-cols-2 gap-3 text-sm">
                  <div>
                    <dt className="text-muted-foreground">{t('exports.stateSummary.columns')}</dt>
                    <dd className="font-medium">{gridState.columns.length}</dd>
                  </div>
                  <div>
                    <dt className="text-muted-foreground">{t('exports.stateSummary.filters')}</dt>
                    <dd className="font-medium">
                      {Object.keys(gridState.filterModel).length +
                        Object.keys(advancedFilters).length}
                    </dd>
                  </div>
                  <div>
                    <dt className="text-muted-foreground">{t('exports.stateSummary.sort')}</dt>
                    <dd className="font-medium">
                      {gridState.sortModel.length > 0
                        ? t('exports.stateSummary.sortActive')
                        : t('exports.stateSummary.sortNone')}
                    </dd>
                  </div>
                  <div className="col-span-2">
                    <dt className="text-muted-foreground">{t('exports.stateSummary.search')}</dt>
                    <dd className="truncate font-medium">
                      {gridState.search !== ''
                        ? gridState.search
                        : t('exports.stateSummary.searchNone')}
                    </dd>
                  </div>
                </dl>
              ) : null}

              {exportState.createError ? (
                <p className="text-sm text-destructive" role="alert">
                  {exportState.createError}
                </p>
              ) : null}

              <div className="flex justify-end">
                <Button
                  type="button"
                  onClick={handleExport}
                  disabled={exportState.isCreating || !gridState}
                >
                  <Download aria-hidden="true" />
                  {exportState.isCreating ? t('exports.buttons.exporting') : t('exports.buttons.export')}
                </Button>
              </div>
            </>
          )}
        </div>
      </SheetContent>
    </Sheet>
  )
}

interface ExternalExportStartProps {
  isStarting: boolean
  error: string | null
  onClose: () => void
}

/** A report started from the export menu, before its run exists: starting, or refused with the reason. */
function ExternalExportStart({ isStarting, error, onClose }: ExternalExportStartProps) {
  const { t } = useTranslation()

  if (isStarting) {
    return (
      <p className="flex items-center gap-2 text-sm text-muted-foreground">
        <Loader2 aria-hidden="true" className="size-4 animate-spin" />
        {t('exports.starting')}
      </p>
    )
  }

  return (
    <div className="flex flex-col gap-4">
      {error ? (
        <p className="text-sm text-destructive" role="alert">
          {error}
        </p>
      ) : null}
      <div className="flex justify-end">
        <Button type="button" variant="outline" onClick={onClose}>
          {t('exports.buttons.close')}
        </Button>
      </div>
    </div>
  )
}

import type { ChangeEvent } from 'react'
import { useTranslation } from 'react-i18next'
import { ChevronsDownUp, ChevronsUpDown, Download, RefreshCw, RotateCcw, Search } from 'lucide-react'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { formatDateTime } from '@/lib/formatting/date-display'
import type { WorkOrderTreeDimension } from '@/features/work-orders/tree/work-order-tree-api'
import { cn } from '@/lib/utils'
import { treeLevelColorClass } from '@/features/work-orders/tree/work-order-tree-settings'

interface WorkOrderTreeActionsProps {
  levels: WorkOrderTreeDimension[]
  searchText: string
  onSearchChange: (value: string) => void
  onExpandAll: () => void
  onCollapseAll: () => void
  onExportCsv: () => void
  onRefresh: () => void
  onReset: () => void
  isFetching: boolean
  generatedAt: string | null
}

/** The row above the Albero grid: the levels path, "Cerca nei nodi", the grid commands and "Reimposta". */
export function WorkOrderTreeActions({
  levels,
  searchText,
  onSearchChange,
  onExpandAll,
  onCollapseAll,
  onExportCsv,
  onRefresh,
  onReset,
  isFetching,
  generatedAt,
}: WorkOrderTreeActionsProps) {
  const { t } = useTranslation()

  return (
    <div className="flex flex-wrap items-center justify-between gap-2">
      <p className="flex min-w-0 flex-wrap items-center gap-1 text-xs text-muted-foreground">
        <span className="font-medium uppercase">{t('workOrders.tree.pathLabel')}:</span>
        {levels.map((level, index) => (
          <span key={level} className="inline-flex items-center gap-1">
            {index > 0 ? <span aria-hidden>→</span> : null}
            <span aria-hidden className={cn('size-2 rounded-full', treeLevelColorClass(index))} />
            {`${index + 1}. ${t(`workOrders.tree.dimensions.${level}`)}`}
          </span>
        ))}
      </p>

      <div className="flex flex-wrap items-center gap-1.5">
        {generatedAt ? (
          <span className="text-xs text-muted-foreground">{t('workOrders.tree.updatedAt', { time: formatDateTime(generatedAt) })}</span>
        ) : null}
        <div className="relative">
          <Search className="pointer-events-none absolute top-1/2 left-2 size-3.5 -translate-y-1/2 text-muted-foreground" aria-hidden />
          <Input
            type="search"
            value={searchText}
            onChange={(event: ChangeEvent<HTMLInputElement>) => onSearchChange(event.target.value)}
            placeholder={t('workOrders.tree.searchPlaceholder')}
            aria-label={t('workOrders.tree.searchLabel')}
            className="h-8 w-48 pl-7 text-xs"
          />
        </div>
        <Button type="button" variant="outline" size="icon-sm" onClick={onExpandAll} aria-label={t('workOrders.tree.expandAll')} title={t('workOrders.tree.expandAll')}>
          <ChevronsUpDown />
        </Button>
        <Button type="button" variant="outline" size="icon-sm" onClick={onCollapseAll} aria-label={t('workOrders.tree.collapseAll')} title={t('workOrders.tree.collapseAll')}>
          <ChevronsDownUp />
        </Button>
        <Button type="button" variant="outline" size="sm" onClick={onExportCsv}>
          <Download />
          {t('workOrders.tree.exportCsv')}
        </Button>
        <Button type="button" variant="outline" size="sm" onClick={onReset} title={t('workOrders.tree.resetHint')}>
          <RotateCcw />
          {t('workOrders.tree.reset')}
        </Button>
        <Button type="button" variant="outline" size="sm" onClick={onRefresh} disabled={isFetching}>
          <RefreshCw className={cn(isFetching && 'animate-spin')} />
          {t('workOrders.tree.refresh')}
        </Button>
      </div>
    </div>
  )
}

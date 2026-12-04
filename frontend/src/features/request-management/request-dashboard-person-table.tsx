import { Fragment, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Users } from 'lucide-react'
import { Card } from '@/components/ui/card'
import {
  LEADERBOARD_LABEL_SORT,
  type LeaderboardSort,
  nextLeaderboardSort,
  sortLeaderboard,
} from '@/features/request-management/dashboard-leaderboard'
import type { PersonTable } from '@/features/request-management/dashboard-person-table'
import {
  IndicatorDot,
  OperatorRowHeader,
  OperatorValueCell,
  SortableHeader,
  STICKY_COLUMN_HEADER_CLASS,
  TABLE_ROW_CLASS,
} from '@/features/request-management/request-dashboard-table-cells'
import { useStatisticsCellFormat } from '@/features/request-management/use-request-statistics-format-rules'
import { cn } from '@/lib/utils'

/** A roster opens A to Z: it is a list of people, not a ranking. */
const DEFAULT_SORT: LeaderboardSort = { key: LEADERBOARD_LABEL_SORT, direction: 'asc' }

/** The divider that opens every category's block of columns. */
const GROUP_START_CLASS = 'border-l'

export interface DashboardPersonTableProps {
  table: PersonTable
}

/**
 * The "Per persona" view of the statistics (user request 2026-12-04): one row
 * per operator, a heading per category spanning that category's columns, and
 * under it one sortable column per indicator. Every column heading is named
 * "category - indicator" for assistive tech and on hover, since the indicator
 * label alone repeats in every category.
 */
export function DashboardPersonTable({ table }: DashboardPersonTableProps) {
  const { t } = useTranslation()
  const [sort, setSort] = useState<LeaderboardSort>(DEFAULT_SORT)
  const formatOf = useStatisticsCellFormat()
  const rows = sortLeaderboard(table.rows, sort)
  const toggleSort = (key: string) => setSort((current) => nextLeaderboardSort(current, key))
  const title = t('requestManagement.dashboard.person.title')

  return (
    <Card className="min-w-0 gap-3 py-3">
      <div className="flex items-center gap-2 px-3">
        <Users aria-hidden="true" className="size-3.5 text-primary" />
        <h3 className="text-sm font-semibold">{title}</h3>
      </div>
      <div className="w-0 min-w-full overflow-x-auto">
        <table className="w-full text-xs">
          <caption className="sr-only">{title}</caption>
          <thead>
            <tr className="text-muted-foreground">
              <SortableHeader
                sort={sort}
                columnKey={LEADERBOARD_LABEL_SORT}
                onSort={toggleSort}
                rowSpan={2}
                className={cn(STICKY_COLUMN_HEADER_CLASS, 'border-b align-bottom')}
              >
                {t('requestManagement.dashboard.leaderboard.operator')}
              </SortableHeader>
              {table.groups.map((group) => (
                <th
                  key={group.key}
                  scope="colgroup"
                  colSpan={group.columns.length}
                  className={cn(GROUP_START_CLASS, 'border-b px-2 py-1.5 text-center font-semibold text-foreground')}
                >
                  <span className="mx-auto block max-w-64 truncate" title={group.label}>
                    {group.label}
                  </span>
                </th>
              ))}
            </tr>
            <tr className="border-b text-muted-foreground">
              {table.groups.map((group) => (
                <Fragment key={group.key}>
                  {group.columns.map((column, index) => (
                    <SortableHeader
                      key={column.key}
                      sort={sort}
                      columnKey={column.key}
                      onSort={toggleSort}
                      title={`${group.label} - ${column.label}`}
                      label={`${group.label} - ${column.label}`}
                      className={cn('min-w-24 px-2 py-1.5 text-right font-medium', index === 0 && GROUP_START_CLASS)}
                      buttonClassName={cn('ml-auto', sort.key === column.key && 'text-foreground')}
                    >
                      <IndicatorDot indicatorKey={column.indicatorKey} />
                      <span className="line-clamp-2 text-right">{column.label}</span>
                    </SortableHeader>
                  ))}
                </Fragment>
              ))}
            </tr>
          </thead>
          <tbody>
            {rows.map((row) => (
              <tr key={row.label} className={TABLE_ROW_CLASS}>
                <OperatorRowHeader row={row} />
                {table.groups.map((group) =>
                  group.columns.map((column, index) => (
                    <OperatorValueCell
                      key={column.key}
                      label={`${row.label} - ${group.label} - ${column.label}`}
                      value={row.values[column.key] ?? 0}
                      max={column.max}
                      breakdown={row.breakdowns[column.key]}
                      active={sort.key === column.key}
                      format={formatOf(group.key, column.indicatorKey, row.values[column.key] ?? 0)}
                      className={index === 0 ? GROUP_START_CLASS : undefined}
                    />
                  )),
                )}
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </Card>
  )
}

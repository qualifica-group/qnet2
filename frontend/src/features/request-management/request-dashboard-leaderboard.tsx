import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Trophy } from 'lucide-react'
import { Card } from '@/components/ui/card'
import {
  defaultLeaderboardSort,
  LEADERBOARD_LABEL_SORT,
  type Leaderboard,
  type LeaderboardSort,
  nextLeaderboardSort,
  sortLeaderboard,
} from '@/features/request-management/dashboard-leaderboard'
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

/** Places that get a podium badge (D-3). */
const PODIUM_SIZE = 3
const PODIUM_CLASS = ['bg-warning/15 text-warning', 'bg-muted text-foreground', 'bg-chart-1/15 text-chart-1'] as const

/** Rank cell: a podium badge for the top three of a by-value ranking (never for a 0), a plain number otherwise. */
function RankBadge({ rank, podium }: { rank: number | null; podium: boolean }) {
  if (rank === null) {
    return <span className="text-muted-foreground">—</span>
  }
  if (!podium || rank > PODIUM_SIZE) {
    return <span className="tabular-nums text-muted-foreground">{rank}</span>
  }

  return (
    <span
      className={cn(
        'inline-flex size-6 items-center justify-center gap-0.5 rounded-full text-xs font-semibold tabular-nums',
        PODIUM_CLASS[rank - 1],
      )}
    >
      {rank === 1 ? <Trophy aria-hidden="true" className="size-3" /> : rank}
      {rank === 1 ? <span className="sr-only">1</span> : null}
    </span>
  )
}

export interface DashboardLeaderboardProps {
  leaderboard: Leaderboard
  /** The category the ranking belongs to: its conditional formatting rules color the cells (spec 0453). */
  categoryKey: string
}

/**
 * The operator ranking of one category (spec 0192 D-3): the former
 * per-indicator operator charts as ONE sortable table. Every indicator is a
 * column with an inline bar against its own maximum; the heading button
 * sorts (descending first, again to flip) and exposes `aria-sort`. "Non
 * assegnato" is listed last and never ranked.
 */
export function DashboardLeaderboard({ leaderboard, categoryKey }: DashboardLeaderboardProps) {
  const { t } = useTranslation()
  const formatOf = useStatisticsCellFormat()
  const [sort, setSort] = useState<LeaderboardSort>(() => defaultLeaderboardSort(leaderboard))
  const rows = sortLeaderboard(leaderboard.rows, sort)
  const podium = sort.key !== LEADERBOARD_LABEL_SORT && sort.direction === 'desc'
  const toggleSort = (key: string) => setSort((current) => nextLeaderboardSort(current, key))

  return (
    <Card className="min-w-0 gap-3 py-3">
      <div className="flex items-center gap-2 px-3">
        <Trophy aria-hidden="true" className="size-3.5 text-warning" />
        <h3 className="text-sm font-semibold">{t('requestManagement.dashboard.leaderboard.title')}</h3>
      </div>
      <div className="w-0 min-w-full overflow-x-auto">
        <table className="w-full text-xs">
          <caption className="sr-only">{t('requestManagement.dashboard.leaderboard.title')}</caption>
          <thead>
            <tr className="border-b text-muted-foreground">
              <th scope="col" className="w-10 px-3 py-1.5 text-left font-medium">
                {t('requestManagement.dashboard.leaderboard.rank')}
              </th>
              <SortableHeader
                sort={sort}
                columnKey={LEADERBOARD_LABEL_SORT}
                onSort={toggleSort}
                className={STICKY_COLUMN_HEADER_CLASS}
              >
                {t('requestManagement.dashboard.leaderboard.operator')}
              </SortableHeader>
              {leaderboard.columns.map((column) => (
                <SortableHeader
                  key={column.key}
                  sort={sort}
                  columnKey={column.key}
                  onSort={toggleSort}
                  title={column.label}
                  className="min-w-24 px-2 py-1.5 text-right font-medium"
                  buttonClassName={cn('ml-auto', sort.key === column.key && 'text-foreground')}
                >
                  <IndicatorDot indicatorKey={column.key} />
                  <span className="line-clamp-2 text-right">{column.label}</span>
                </SortableHeader>
              ))}
            </tr>
          </thead>
          <tbody>
            {rows.map((row, index) => (
              <tr key={row.label} className={TABLE_ROW_CLASS}>
                <td className="px-3 py-1.5">
                  {/* "Non assegnato" always sorts last, so the index IS the rank of every other row. */}
                  <RankBadge
                    rank={row.unassigned ? null : index + 1}
                    podium={podium && (row.values[sort.key] ?? 0) > 0}
                  />
                </td>
                <OperatorRowHeader row={row} />
                {leaderboard.columns.map((column) => (
                  <OperatorValueCell
                    key={column.key}
                    label={`${row.label} - ${column.label}`}
                    value={row.values[column.key] ?? 0}
                    max={column.max}
                    breakdown={row.breakdowns[column.key]}
                    active={sort.key === column.key}
                    format={formatOf(categoryKey, column.key, row.values[column.key] ?? 0)}
                  />
                ))}
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </Card>
  )
}

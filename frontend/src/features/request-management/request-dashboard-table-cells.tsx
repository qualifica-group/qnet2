import type { ReactNode } from 'react'
import { ArrowDown, ArrowUp, ArrowUpDown } from 'lucide-react'
import { UserAvatar } from '@/components/user-avatar'
import { toPercentage } from '@/components/ui/stat-chart-tokens'
import type { RequestDashboardChartPoint } from '@/features/request-management/dashboard-api'
import type { FormatColor } from '@/features/request-management/format-rules-api'
import { indicatorColor } from '@/features/request-management/dashboard-indicator-meta'
import { ariaSort, type LeaderboardRow, type LeaderboardSort } from '@/features/request-management/dashboard-leaderboard'
import { DashboardStatusBreakdown } from '@/features/request-management/request-dashboard-status-breakdown'
import { cn } from '@/lib/utils'

/**
 * The cells the two operator tables share — the per-category ranking (spec
 * 0192 D-3) and the per-person view — so a heading, a name and a value look
 * and behave the same in both.
 */

export const TABLE_ROW_CLASS = 'group border-b last:border-b-0 hover:bg-muted/40'

/** The sticky name heading needs an opaque fill to cover the columns scrolling under it. */
export const STICKY_COLUMN_HEADER_CLASS = 'sticky left-0 z-10 bg-card px-2 py-1.5 text-left font-medium'

/**
 * The sticky name cell needs an OPAQUE fill to cover the columns scrolling
 * under it, so the row's translucent hover tint cannot show through it: on
 * hover it takes the same tint pre-mixed over the card, matching the row.
 */
const STICKY_ROW_HEADER_CLASS =
  'sticky left-0 z-10 bg-card px-2 py-1.5 text-left font-medium group-hover:bg-[color-mix(in_oklab,var(--muted)_40%,var(--card))]'

const HEADER_BUTTON_CLASS =
  'inline-flex max-w-full items-center gap-1 rounded-md px-1 py-0.5 outline-none hover:text-foreground focus-visible:ring-[2px] focus-visible:ring-ring/50'

function SortIcon({ sort, columnKey }: { sort: LeaderboardSort; columnKey: string }) {
  const Icon = sort.key !== columnKey ? ArrowUpDown : sort.direction === 'asc' ? ArrowUp : ArrowDown

  return <Icon aria-hidden="true" className={cn('size-3 shrink-0', sort.key !== columnKey && 'opacity-40')} />
}

export interface SortableHeaderProps {
  sort: LeaderboardSort
  columnKey: string
  onSort: (key: string) => void
  children: ReactNode
  className?: string
  buttonClassName?: string
  title?: string
  /** Names the heading and its button when the visible text alone is ambiguous; must contain that text. */
  label?: string
  rowSpan?: number
}

/** A column heading whose button sorts the table and exposes `aria-sort`. */
export function SortableHeader({
  sort,
  columnKey,
  onSort,
  children,
  className,
  buttonClassName,
  title,
  label,
  rowSpan,
}: SortableHeaderProps) {
  return (
    <th scope="col" rowSpan={rowSpan} aria-sort={ariaSort(sort, columnKey)} aria-label={label} className={className}>
      <button
        type="button"
        title={title}
        aria-label={label}
        className={cn(HEADER_BUTTON_CLASS, buttonClassName)}
        onClick={() => onSort(columnKey)}
      >
        {children}
        <SortIcon sort={sort} columnKey={columnKey} />
      </button>
    </th>
  )
}

/** The colored dot that ties a heading to its indicator's bars and pills. */
export function IndicatorDot({ indicatorKey }: { indicatorKey: string }) {
  return (
    <span
      aria-hidden="true"
      className="size-2 shrink-0 rounded-full"
      style={{ backgroundColor: indicatorColor(indicatorKey) }}
    />
  )
}

/** The operator's row heading: avatar and name, "Non assegnato" muted. */
export function OperatorRowHeader({ row }: { row: LeaderboardRow }) {
  return (
    <th scope="row" className={STICKY_ROW_HEADER_CLASS}>
      <span className="flex min-w-36 items-center gap-2">
        <UserAvatar name={row.label} size="sm" />
        <span className={cn('truncate', row.unassigned && 'text-muted-foreground italic')}>{row.label}</span>
      </span>
    </th>
  )
}

export interface OperatorValueCellProps {
  /** What the number counts ("operator - column"), to name the breakdown trigger. */
  label: string
  value: number
  /** Highest value of the column: the inline bar is proportional to it. */
  max: number
  breakdown: RequestDashboardChartPoint[] | undefined
  /** The column the table is sorted on keeps its bar at full strength. */
  active: boolean
  /** The conditional formatting color of this value (spec 0453): the only color of pill and bar. */
  format?: FormatColor | null
  className?: string
}

/**
 * One operator's value: a pill (a zero stays muted so the eye lands on real
 * numbers), its split by status on hover when computed, and a neutral bar
 * against the column's maximum. Only a formatting rule colors pill and bar.
 */
export function OperatorValueCell({ label, value, max, breakdown, active, format, className }: OperatorValueCellProps) {
  const pill = (
    <span
      className={cn(
        'inline-block min-w-7 rounded-md px-1.5 py-0.5 text-center tabular-nums',
        value > 0 || format ? 'font-semibold text-foreground' : 'text-muted-foreground',
      )}
      style={format ? { backgroundColor: format.fill, color: format.text } : undefined}
    >
      {value.toLocaleString()}
    </span>
  )

  return (
    <td className={cn('px-2 py-1.5 text-right', className)}>
      {breakdown ? (
        <DashboardStatusBreakdown label={label} lines={breakdown}>
          {pill}
        </DashboardStatusBreakdown>
      ) : (
        pill
      )}
      <span aria-hidden="true" className="mt-1 ml-auto block h-1 w-full max-w-24 overflow-hidden rounded-full bg-muted">
        <span
          className={cn('block h-full rounded-full', format ? null : 'bg-muted-foreground', active ? null : 'opacity-60')}
          style={{ width: `${toPercentage(value, max)}%`, backgroundColor: format?.fill }}
        />
      </span>
    </td>
  )
}

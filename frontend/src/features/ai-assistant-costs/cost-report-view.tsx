import { useTranslation } from 'react-i18next'
import { ReportBarChart } from '@/components/ui/report-bar-chart'
import { ReportRadarChart } from '@/components/ui/report-radar-chart'
import { ReportStackedColumnChart } from '@/components/ui/report-stacked-column-chart'
import { StatStackedBar } from '@/components/ui/stat-stacked-bar'
import { chartToneColor } from '@/components/ui/stat-chart-tokens'
import { StatCard } from '@/components/ui/stat-card'
import { TrendLineChart } from '@/components/ui/trend-line-chart'
import { FunctionCostTable, ModelCostTable, UserCostTable } from '@/features/ai-assistant-costs/cost-tables'
import { formatCount, formatUsd, formatUsdNumber, formatUsdRounded } from '@/features/ai-assistant-costs/format'
import type { AiCostCaps, AiCostDaily, AiCostReport } from '@/features/ai-assistant-costs/types'

function CapsCard({ caps }: { caps: AiCostCaps }) {
  const { t } = useTranslation('aiAssistantCosts')
  const cap = (value: string | null) => (value === null ? t('caps.noCap') : formatUsd(value))

  return (
    <section aria-label={t('caps.title')} className="grid grid-cols-1 gap-3 sm:grid-cols-3">
      <StatCard label={t('caps.spent')} value={formatUsd(caps.spent_total_usd)} subtitle={`${t('caps.month')} ${caps.month}`} />
      <StatCard label={t('caps.capTotal')} value={cap(caps.spend_cap_total_usd)} />
      <StatCard label={t('caps.capPerson')} value={cap(caps.spend_cap_person_usd)} />
    </section>
  )
}

const OUTCOMES = [
  { key: 'completed', label: 'outcomes.completed', tone: 1 },
  { key: 'failed', label: 'outcomes.failed', tone: 2 },
  { key: 'limit_reached', label: 'outcomes.limitReached', tone: 3 },
] as const

/** A radar with fewer axes collapses into a line: below this many functions the same figures are drawn as bars. */
const MIN_RADAR_AXES = 3

/** The period's requests split by outcome as one stacked bar with its legend. */
function OutcomeSplit({ daily }: { daily: AiCostDaily[] }) {
  const { t } = useTranslation('aiAssistantCosts')
  const items = OUTCOMES.map((outcome) => ({
    key: outcome.key,
    label: t(outcome.label),
    value: daily.reduce((sum, day) => sum + day[outcome.key], 0),
    color: chartToneColor(outcome.tone),
  }))
  const total = items.reduce((sum, item) => sum + item.value, 0)

  return (
    <section aria-label={t('charts.outcomeSplit')}>
      <StatStackedBar title={t('charts.outcomeSplit')} items={total === 0 ? [] : items} total={total} formatValue={formatCount} emptyLabel={t('charts.emptyRequests')} />
    </section>
  )
}

/** Tiles, charts and tables of one report. Charts load lazily (recharts stays out of the page chunk). */
export function CostReportView({ report }: { report: AiCostReport }) {
  const { t } = useTranslation('aiAssistantCosts')
  const { totals } = report
  // The backend sends every day of the period, zeros included: a period with nothing to show draws no empty chart
  const daily = totals.requests === 0 && Number(totals.cost_usd) === 0 ? [] : report.daily
  const functionPoints = report.by_function.map((row) => ({ label: row.name ?? t('tables.noFunction'), value: Number(row.cost_usd) }))

  return (
    <div className="flex flex-col gap-4">
      <section aria-label={t('totals.cost')} className="grid grid-cols-2 gap-3 lg:grid-cols-3 xl:grid-cols-4">
        <StatCard className="col-span-2 lg:col-span-1" label={t('totals.cost')} value={formatUsd(totals.cost_usd)} />
        <StatCard label={t('totals.requests')} value={formatCount(totals.requests)} />
        <StatCard
          label={t('totals.averageCost')}
          value={report.average_cost_per_request_usd === null ? t('totals.noAverage') : formatUsdRounded(report.average_cost_per_request_usd)}
        />
        <StatCard label={t('totals.inputTokens')} value={formatCount(totals.input_tokens)} />
        <StatCard label={t('totals.outputTokens')} value={formatCount(totals.output_tokens)} />
        <StatCard label={t('totals.cacheRead')} value={formatCount(totals.cache_read_tokens)} />
        <StatCard label={t('totals.reasoning')} value={formatCount(totals.reasoning_tokens)} />
      </section>
      <div className="grid grid-cols-1 gap-3 lg:grid-cols-2">
        <TrendLineChart
          title={t('charts.byDay')}
          months={daily.map((day) => day.date)}
          series={[
            { key: 'cost', label: t('tables.cost'), values: daily.map((day) => Number(day.cost_usd)) },
            { key: 'average', label: t('charts.movingAverage'), values: daily.map((day) => Number(day.moving_average_usd)) },
          ]}
          formatValue={formatUsdNumber}
          emptyLabel={t('charts.empty')}
        />
        <ReportStackedColumnChart
          title={t('charts.requestsByOutcome')}
          categories={daily.map((day) => day.date)}
          series={OUTCOMES.map((outcome) => ({
            key: outcome.key,
            label: t(outcome.label),
            values: daily.map((day) => day[outcome.key]),
            color: chartToneColor(outcome.tone),
          }))}
          formatValue={formatCount}
          emptyLabel={t('charts.emptyRequests')}
        />
        {functionPoints.length >= MIN_RADAR_AXES ? (
          <ReportRadarChart title={t('charts.byFunction')} points={functionPoints} formatValue={formatUsdNumber} emptyLabel={t('charts.empty')} />
        ) : (
          <ReportBarChart title={t('charts.byFunction')} points={functionPoints} formatValue={formatUsdNumber} emptyLabel={t('charts.empty')} allowDecimals />
        )}
        <ReportBarChart
          title={t('charts.byModel')}
          points={report.by_model.map((row) => ({ label: row.model_id, value: Number(row.cost_usd) }))}
          formatValue={formatUsdNumber}
          emptyLabel={t('charts.empty')}
          allowDecimals
        />
      </div>
      <OutcomeSplit daily={report.daily} />
      <div className="grid grid-cols-1 gap-3 xl:grid-cols-2">
        <FunctionCostTable rows={report.by_function} />
        <ModelCostTable rows={report.by_model} />
      </div>
      <UserCostTable rows={report.by_user} />
      <CapsCard caps={report.caps} />
    </div>
  )
}

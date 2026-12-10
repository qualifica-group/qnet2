import { useTranslation } from 'react-i18next'
import { ReportBarChart } from '@/components/ui/report-bar-chart'
import { ReportRoseChart } from '@/components/ui/report-rose-chart'
import { ReportStackedColumnChart } from '@/components/ui/report-stacked-column-chart'
import { TrendLineChart } from '@/components/ui/trend-line-chart'
import { StatStackedBar } from '@/components/ui/stat-stacked-bar'
import { chartToneColor } from '@/components/ui/stat-chart-tokens'
import { StatCard } from '@/components/ui/stat-card'
import { FunctionCostTable, ModelCostTable, UserCostTable } from '@/features/ai-assistant-costs/cost-tables'
import { CAP_DECIMALS, formatCount, formatShare, formatUsd } from '@/features/ai-assistant-costs/format'
import type { AiCostCaps, AiCostDaily, AiCostReport } from '@/features/ai-assistant-costs/types'

function CapsCard({ caps }: { caps: AiCostCaps }) {
  const { t } = useTranslation('aiAssistantCosts')
  const cap = (value: string | null) => (value === null ? t('caps.noCap') : formatUsd(value, CAP_DECIMALS))

  return (
    <section aria-label={t('caps.title')} className="grid grid-cols-1 gap-3 sm:grid-cols-3">
      <StatCard label={t('caps.spent')} value={formatUsd(caps.spent_total_usd)} subtitle={caps.period ? t(`periodField.${caps.period}`, { ns: 'aiAssistantSpendLimits' }) : `${t('caps.month')} ${caps.month}`} />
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

/** A rose with fewer petals reads as a pair of bars: below this many functions the same figures are drawn as bars. */
const MIN_ROSE_PETALS = 3

/** Model id without the author prefix (`deepseek/deepseek-v4-flash-0731` -> `deepseek-v4-flash-0731`); an id without `/` stays as is. */
function withoutAuthorPrefix(modelId: string): string {
  return modelId.slice(modelId.indexOf('/') + 1)
}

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

/** The one series color of the costs page: the same slot in every chart, an accessible one in dark mode too. */
const SERIES_CLASS = '[--series:var(--chart-1)] dark:[--series:var(--chart-2)]'
const SERIES_COLOR = 'var(--series)'

/** Tiles, charts and tables of one report. */
export function CostReportView({ report }: { report: AiCostReport }) {
  const { t } = useTranslation('aiAssistantCosts')
  const { totals } = report
  // The backend sends every day of the period, zeros included: a period with nothing to show draws no empty chart
  const daily = totals.requests === 0 && Number(totals.cost_usd) === 0 ? [] : report.daily
  const functionPoints = report.by_function.map((row) => ({
    key: String(row.business_function_id ?? 'none'),
    label: row.name ?? t('tables.noFunction'),
    value: Number(row.cost_usd),
    previousValue: Number(row.previous_cost_usd),
  }))
  const headline = (values: number[], format: (value: number) => string) => ({ label: t('charts.total'), value: format(values.reduce((sum, value) => sum + value, 0)) })
  // The highlight, its read-out and the entrance are the shared language of every chart of the page
  const shared = { highlight: true, animated: true, className: SERIES_CLASS } as const
  const dayLabels = daily.map((day) => day.date)
  const modelPoints = report.by_model.map((row) => ({ label: row.model_id, value: Number(row.cost_usd) }))

  return (
    <div className="flex flex-col gap-4">
      <section aria-label={t('totals.cost')} className="grid grid-cols-2 gap-3 lg:grid-cols-3 xl:grid-cols-4">
        <StatCard className="col-span-2 lg:col-span-1" label={t('totals.cost')} value={formatUsd(totals.cost_usd)} />
        <StatCard label={t('totals.requests')} value={formatCount(totals.requests)} />
        <StatCard
          label={t('totals.averageCost')}
          value={report.average_cost_per_request_usd === null ? t('totals.noAverage') : formatUsd(report.average_cost_per_request_usd)}
        />
        <StatCard label={t('totals.inputTokens')} value={formatCount(totals.input_tokens)} />
        <StatCard label={t('totals.outputTokens')} value={formatCount(totals.output_tokens)} />
        <StatCard label={t('totals.cacheRead')} value={formatCount(totals.cache_read_tokens)} />
        <StatCard label={t('totals.reasoning')} value={formatCount(totals.reasoning_tokens)} />
      </section>
      <div className="grid grid-cols-1 gap-3 lg:grid-cols-2">
        <TrendLineChart
          {...shared}
          title={t('charts.byDay')}
          months={dayLabels}
          series={[
            { key: 'cost', label: t('tables.cost'), values: daily.map((day) => Number(day.cost_usd)), color: SERIES_COLOR },
            { key: 'average', label: t('charts.movingAverage'), values: daily.map((day) => Number(day.moving_average_usd)), color: 'var(--muted-foreground)', dashed: true },
          ]}
          headline={headline(daily.map((day) => Number(day.cost_usd)), formatUsd)}
          formatValue={formatUsd}
          emptyLabel={t('charts.empty')}
        />
        <ReportStackedColumnChart
          {...shared}
          title={t('charts.requestsByOutcome')}
          categories={dayLabels}
          series={OUTCOMES.map((outcome) => ({
            key: outcome.key,
            label: t(outcome.label),
            values: daily.map((day) => day[outcome.key]),
            color: chartToneColor(outcome.tone),
          }))}
          headline={headline(daily.flatMap((day) => OUTCOMES.map((outcome) => day[outcome.key])), formatCount)}
          formatValue={formatCount}
          emptyLabel={t('charts.emptyRequests')}
        />
        {functionPoints.length >= MIN_ROSE_PETALS ? (
          <ReportRoseChart
            animated
            className={SERIES_CLASS}
            title={t('charts.byFunction')}
            points={functionPoints}
            totalLabel={t('rose.total')}
            othersLabel={t('rose.others')}
            currentLabel={t('rose.current')}
            previousLabel={t('rose.previous')}
            color={SERIES_COLOR}
            formatValue={formatUsd}
            formatShare={formatShare}
            emptyLabel={t('charts.empty')}
          />
        ) : (
          <ReportBarChart
            {...shared}
            title={t('charts.byFunction')}
            points={functionPoints}
            color={SERIES_COLOR}
            headline={headline(functionPoints.map((point) => point.value), formatUsd)}
            formatValue={formatUsd}
            formatShare={formatShare}
            allowDecimals
            fitLabels
            emptyLabel={t('charts.empty')}
          />
        )}
        <ReportBarChart
          {...shared}
          title={t('charts.byModel')}
          points={modelPoints}
          color={SERIES_COLOR}
          headline={headline(modelPoints.map((point) => point.value), formatUsd)}
          formatValue={formatUsd}
          formatShare={formatShare}
          allowDecimals
          fitLabels
          formatLabel={withoutAuthorPrefix}
          emptyLabel={t('charts.empty')}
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

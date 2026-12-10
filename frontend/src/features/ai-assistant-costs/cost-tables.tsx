import { useTranslation } from 'react-i18next'
import { CostGrid } from '@/features/ai-assistant-costs/cost-grid'
import type { AiCostFunction, AiCostModel, AiCostUser } from '@/features/ai-assistant-costs/types'

/** How many people the "by person" table lists, most expensive first. */
export const TOP_USERS = 10

export function FunctionCostTable({ rows }: { rows: AiCostFunction[] }) {
  const { t } = useTranslation('aiAssistantCosts')

  return (
    <CostGrid
      title={t('tables.byFunction')}
      nameHeader={t('tables.function')}
      note={t('tables.functionNote')}
      rows={rows.map((row) => ({
        key: String(row.business_function_id ?? 'none'),
        name: row.name ?? t('tables.noFunction'),
        requests: row.requests,
        cost: row.cost_usd,
      }))}
    />
  )
}

export function UserCostTable({ rows }: { rows: AiCostUser[] }) {
  const { t } = useTranslation('aiAssistantCosts')

  return (
    <CostGrid
      title={t('tables.byUser', { count: TOP_USERS })}
      nameHeader={t('tables.user')}
      rows={rows.slice(0, TOP_USERS).map((row) => ({
        key: String(row.user_id),
        name: row.name ?? t('tables.deletedPerson'),
        requests: row.requests,
        inputTokens: row.input_tokens,
        outputTokens: row.output_tokens,
        cost: row.cost_usd,
      }))}
    />
  )
}

export function ModelCostTable({ rows }: { rows: AiCostModel[] }) {
  const { t } = useTranslation('aiAssistantCosts')

  return (
    <CostGrid
      title={t('tables.byModel')}
      nameHeader={t('tables.model')}
      rows={rows.map((row) => ({
        key: row.model_id,
        name: row.model_id,
        requests: row.requests,
        inputTokens: row.input_tokens,
        outputTokens: row.output_tokens,
        cost: row.cost_usd,
      }))}
    />
  )
}

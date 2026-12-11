import { useMemo, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { ClientGrid } from '@/components/data-table/client-grid'
import { formatUsd } from '@/features/ai-assistant-costs/format'
import { functionColumns, type FunctionGridRow } from '@/features/ai-assistant-spend-limits/function-grid-columns'
import { formatItalianDateTime } from '@/features/ai-assistant-spend-limits/format'
import { lastResetText } from '@/features/ai-assistant-spend-limits/limit-editor-support'
import { LimitTabFrame } from '@/features/ai-assistant-spend-limits/limit-tab-frame'
import { SpendPeriodField } from '@/features/ai-assistant-spend-limits/spend-period-field'
import type { FunctionLimitsEditor } from '@/features/ai-assistant-spend-limits/use-function-limits-editor'

const MAX_VISIBLE_ROWS = 15

/** "Functions" tab: the limit of each active function and of each of its people, its spending and its reset. */
export function FunctionsTab({ editor }: { editor: FunctionLimitsEditor }) {
  const { t } = useTranslation('aiAssistantSpendLimits')
  const [search, setSearch] = useState('')
  const { reading, rows, resettingId, setAmount, setMemberAmount, resetNow } = editor

  const gridRows = useMemo<FunctionGridRow[]>(
    () =>
      rows
        .filter(({ item }) => item.name.toLowerCase().includes(search.trim().toLowerCase()))
        .map(({ item, amountText, memberText }) => ({
          id: item.id,
          name: item.name,
          typeLabel: t(`functions.types.${item.type ?? 'none'}`),
          membersCount: item.members_count,
          amountText,
          memberText,
          spent: formatUsd(item.spent_usd),
          nextReset: reading ? formatItalianDateTime(reading.next_reset_at) : '',
          lastReset: lastResetText(t, item.reset_at, item.reset_by),
          resetting: resettingId === item.id,
        })),
    [rows, search, reading, resettingId, t],
  )

  const columnDefs = useMemo(
    () => functionColumns(t, { onAmountChange: setAmount, onMemberAmountChange: setMemberAmount, onReset: resetNow }),
    [t, setAmount, setMemberAmount, resetNow],
  )

  return (
    <LimitTabFrame
      isLoading={editor.isLoading}
      isError={editor.isError || !reading}
      top={
        <>
          <SpendPeriodField value={editor.period} onChange={editor.setPeriod} />
          <p className="text-xs text-muted-foreground">{t('functions.rules')}</p>
        </>
      }
      searchLabel={t('functions.search.label')}
      searchPlaceholder={t('functions.search.placeholder')}
      search={search}
      onSearchChange={setSearch}
      isEmpty={gridRows.length === 0}
      emptyText={t('functions.empty')}
      isDirty={editor.isDirty}
      isValid={editor.isValid}
      isSaving={editor.isSaving}
      invalidAmounts={editor.invalidAmounts}
      onSave={editor.submit}
    >
      <ClientGrid<FunctionGridRow> columnDefs={columnDefs} getRowId={(row) => String(row.id)} interactiveCells fullHeaders label={t('tabs.functions')} maxRows={MAX_VISIBLE_ROWS} rowData={gridRows} />
    </LimitTabFrame>
  )
}

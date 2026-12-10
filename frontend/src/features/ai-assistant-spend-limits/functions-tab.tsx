import { useMemo, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { ClientGrid } from '@/components/data-table/client-grid'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Skeleton } from '@/components/ui/skeleton'
import { formatUsd } from '@/features/ai-assistant-costs/format'
import { functionColumns, type FunctionGridRow } from '@/features/ai-assistant-spend-limits/function-grid-columns'
import { formatItalianDateTime } from '@/features/ai-assistant-spend-limits/format'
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
          lastReset:
            item.reset_at && item.reset_by
              ? t('lastReset.by', { name: item.reset_by.name, date: formatItalianDateTime(item.reset_at) })
              : t('lastReset.never'),
          resetting: resettingId === item.id,
        })),
    [rows, search, reading, resettingId, t],
  )

  const columnDefs = useMemo(
    () => functionColumns(t, { onAmountChange: setAmount, onMemberAmountChange: setMemberAmount, onReset: resetNow }),
    [t, setAmount, setMemberAmount, resetNow],
  )

  if (editor.isLoading) return <Skeleton className="h-64 w-full" aria-busy="true" />
  if (editor.isError || !reading) return <p role="alert" className="text-sm text-destructive">{t('loadError')}</p>

  return (
    <div className="flex flex-col gap-3">
      <SpendPeriodField value={editor.period} onChange={editor.setPeriod} />
      <p className="text-xs text-muted-foreground">{t('functions.rules')}</p>
      <Input
        type="search"
        aria-label={t('functions.search.label')}
        placeholder={t('functions.search.placeholder')}
        value={search}
        onChange={(event) => setSearch(event.target.value)}
        className="max-w-xs"
      />
      {gridRows.length === 0 ? (
        <p className="rounded-xl border border-border bg-card px-3 py-4 text-xs text-muted-foreground">{t('functions.empty')}</p>
      ) : (
        <ClientGrid<FunctionGridRow>
          columnDefs={columnDefs}
          getRowId={(row) => String(row.id)}
          interactiveCells
          label={t('tabs.functions')}
          maxRows={MAX_VISIBLE_ROWS}
          rowData={gridRows}
        />
      )}
      <div className="flex justify-end">
        <Button type="button" onClick={editor.submit} disabled={!editor.isDirty || !editor.isValid || editor.isSaving}>
          {t(editor.isSaving ? 'actions.saving' : 'actions.save')}
        </Button>
      </div>
    </div>
  )
}

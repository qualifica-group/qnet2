import { useId, useMemo, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { ClientGrid } from '@/components/data-table/client-grid'
import { Checkbox } from '@/components/ui/checkbox'
import { Label } from '@/components/ui/label'
import { CAP_DECIMALS, formatUsd } from '@/features/ai-assistant-costs/format'
import { LimitTabFrame } from '@/features/ai-assistant-spend-limits/limit-tab-frame'
import { SpendAmountField } from '@/features/ai-assistant-spend-limits/spend-amount-field'
import { SpendPeriodField } from '@/features/ai-assistant-spend-limits/spend-period-field'
import { formatItalianDateTime } from '@/features/ai-assistant-spend-limits/format'
import { lastResetText } from '@/features/ai-assistant-spend-limits/limit-editor-support'
import { userLimitColumns, type UserLimitGridRow } from '@/features/ai-assistant-spend-limits/user-limit-grid'
import { effectiveWhileTyping } from '@/features/ai-assistant-spend-limits/user-limit-logic'
import type { UserLimitsEditor } from '@/features/ai-assistant-spend-limits/use-user-limits-editor'

const MAX_VISIBLE_ROWS = 15

/** "People" tab: the general limit and its period, then each person with the own limit, the limit in force, what was spent and the reset. */
export function UsersTab({ editor }: { editor: UserLimitsEditor }) {
  const { t } = useTranslation('aiAssistantSpendLimits')
  const ownOnlyId = useId()
  const [search, setSearch] = useState('')
  const [ownOnly, setOwnOnly] = useState(false)
  const { reading, rows, defaultText, ownText, setOwn, resetNow } = editor

  const gridRows = useMemo<UserLimitGridRow[]>(() => {
    const needle = search.trim().toLowerCase()
    return rows
      .filter((row) => row.name.toLowerCase().includes(needle) && (!ownOnly || ownText(row) !== ''))
      .map((row) => {
        const effective = effectiveWhileTyping(row, ownText(row), defaultText)
        return {
          id: row.id,
          name: row.name,
          functions: row.functions.map((fn) => fn.name).join(', ') || t('users.noFunctions'),
          ownText: ownText(row),
          hasOwn: ownText(row) !== '',
          effective: effective.amount_usd === null ? t('users.noLimit') : formatUsd(effective.amount_usd, CAP_DECIMALS),
          origin: t(`users.origin.${effective.source ?? 'none'}`, { name: effective.function?.name }),
          spent: formatUsd(row.spent_usd, CAP_DECIMALS),
          nextReset: reading ? formatItalianDateTime(reading.next_reset_at) : '',
          lastReset: lastResetText(t, row.reset_at, row.reset_by, 'users.lastReset'),
        }
      })
  }, [rows, search, ownOnly, defaultText, ownText, reading, t])

  const columnDefs = useMemo(() => userLimitColumns(t, setOwn, resetNow), [t, setOwn, resetNow])

  return (
    <LimitTabFrame
      isLoading={editor.isLoading}
      isError={editor.isError || !reading}
      top={
        <div className="flex flex-col gap-4 rounded-xl border border-border bg-card p-4">
          <SpendAmountField label={t('users.defaultAmount')} hint={t('users.defaultHint')} value={defaultText} onChange={editor.setDefault} />
          <SpendPeriodField value={editor.period} onChange={editor.setPeriod} />
        </div>
      }
      searchLabel={t('users.search.label')}
      searchPlaceholder={t('users.search.placeholder')}
      search={search}
      onSearchChange={setSearch}
      filters={
        <div className="flex items-center gap-2">
          <Checkbox id={ownOnlyId} checked={ownOnly} onCheckedChange={(next) => setOwnOnly(next === true)} />
          <Label htmlFor={ownOnlyId} className="text-xs">{t('users.onlyOwn')}</Label>
        </div>
      }
      isEmpty={gridRows.length === 0}
      emptyText={t('users.empty')}
      hint={t('users.hint')}
      isDirty={editor.isDirty}
      isValid={editor.isValid}
      isSaving={editor.isSaving}
      invalidAmounts={editor.invalidAmounts}
      onSave={editor.submit}
    >
      <ClientGrid<UserLimitGridRow> columnDefs={columnDefs} getRowId={(row) => String(row.id)} interactiveCells fullHeaders label={t('tabs.users')} maxRows={MAX_VISIBLE_ROWS} rowData={gridRows} />
    </LimitTabFrame>
  )
}

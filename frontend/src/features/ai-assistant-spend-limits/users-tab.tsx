import { useId, useMemo, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { ClientGrid } from '@/components/data-table/client-grid'
import { Button } from '@/components/ui/button'
import { Checkbox } from '@/components/ui/checkbox'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Skeleton } from '@/components/ui/skeleton'
import { CAP_DECIMALS, formatUsd } from '@/features/ai-assistant-costs/format'
import { SpendAmountField } from '@/features/ai-assistant-spend-limits/spend-amount-field'
import { SpendPeriodField } from '@/features/ai-assistant-spend-limits/spend-period-field'
import { formatItalianDateTime } from '@/features/ai-assistant-spend-limits/format'
import { lastResetText } from '@/features/ai-assistant-spend-limits/spend-reset-texts'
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

  if (editor.isLoading) return <Skeleton className="h-64 w-full" aria-busy="true" />
  if (editor.isError || !reading) return <p role="alert" className="text-sm text-destructive">{t('loadError')}</p>

  return (
    <div className="flex flex-col gap-3">
      <div className="flex flex-col gap-4 rounded-xl border border-border bg-card p-4">
        <SpendAmountField label={t('users.defaultAmount')} hint={t('users.defaultHint')} value={defaultText} onChange={editor.setDefault} />
        <SpendPeriodField value={editor.period} onChange={editor.setPeriod} />
      </div>
      <div className="flex flex-wrap items-center gap-3">
        <Input type="search" aria-label={t('users.search.label')} placeholder={t('users.search.placeholder')} value={search} onChange={(event) => setSearch(event.target.value)} className="max-w-xs" />
        <div className="flex items-center gap-2">
          <Checkbox id={ownOnlyId} checked={ownOnly} onCheckedChange={(next) => setOwnOnly(next === true)} />
          <Label htmlFor={ownOnlyId} className="text-xs">{t('users.onlyOwn')}</Label>
        </div>
      </div>
      {gridRows.length === 0 ? (
        <p className="rounded-xl border border-border bg-card px-3 py-4 text-xs text-muted-foreground">{t('users.empty')}</p>
      ) : (
        <ClientGrid<UserLimitGridRow> columnDefs={columnDefs} getRowId={(row) => String(row.id)} interactiveCells label={t('tabs.users')} maxRows={MAX_VISIBLE_ROWS} rowData={gridRows} />
      )}
      <p className="text-xs text-muted-foreground">{t('users.hint')}</p>
      <div className="flex justify-end">
        <Button type="button" onClick={editor.submit} disabled={!editor.isDirty || !editor.isValid || editor.isSaving}>
          {t(editor.isSaving ? 'actions.saving' : 'actions.save')}
        </Button>
      </div>
    </div>
  )
}

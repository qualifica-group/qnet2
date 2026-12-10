import { useTranslation } from 'react-i18next'
import { Button } from '@/components/ui/button'
import { Skeleton } from '@/components/ui/skeleton'
import { formatUsd } from '@/features/ai-assistant-costs/format'
import { SpendAmountField } from '@/features/ai-assistant-spend-limits/spend-amount-field'
import { SpendPeriodField } from '@/features/ai-assistant-spend-limits/spend-period-field'
import { SpendResetButton } from '@/features/ai-assistant-spend-limits/spend-reset-button'
import { SpendLastReset, SpendNextReset } from '@/features/ai-assistant-spend-limits/spend-reset-texts'
import type { CompanyLimitEditor } from '@/features/ai-assistant-spend-limits/use-company-limit-editor'

/** "Company" tab: the limit of the whole company, its period, what was spent and the reset. */
export function CompanyTab({ editor }: { editor: CompanyLimitEditor }) {
  const { t } = useTranslation('aiAssistantSpendLimits')
  const { reading } = editor

  if (editor.isLoading) return <Skeleton className="h-64 w-full" aria-busy="true" />
  if (editor.isError || !reading) return <p role="alert" className="text-sm text-destructive">{t('loadError')}</p>

  return (
    <div className="flex flex-col gap-4 rounded-xl border border-border bg-card p-4">
      <SpendAmountField label={t('company.amount')} hint={t('company.hint')} value={editor.amountText} onChange={editor.setAmount} />
      <SpendPeriodField value={editor.period} onChange={editor.setPeriod} />
      <div className="flex flex-col gap-1">
        <p className="text-sm font-medium">{t('company.spent', { amount: formatUsd(reading.spent_usd) })}</p>
        <SpendNextReset nextResetAt={reading.next_reset_at} />
        <SpendLastReset resetAt={reading.reset_at} resetBy={reading.reset_by} />
      </div>
      <div className="flex flex-wrap items-center justify-between gap-3">
        <SpendResetButton subjectName={t('company.subject')} onConfirm={editor.resetNow} isPending={editor.isResetting} />
        <Button type="button" onClick={editor.submit} disabled={!editor.isDirty || !editor.isValid || editor.isSaving}>
          {t(editor.isSaving ? 'actions.saving' : 'actions.save')}
        </Button>
      </div>
    </div>
  )
}

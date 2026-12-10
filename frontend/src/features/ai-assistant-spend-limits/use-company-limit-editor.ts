import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import { amountToPayload, formatAmountText, isValidAmountText } from '@/features/ai-assistant-spend-limits/amount'
import {
  useCompanySpendLimit,
  useResetCompanySpendLimit,
  useSaveCompanySpendLimit,
} from '@/features/ai-assistant-spend-limits/hooks'
import type { SpendPeriod } from '@/features/ai-assistant-spend-limits/types'

interface CompanyDraft {
  amount?: string
  period?: SpendPeriod
}

/**
 * The "Company" tab state: the reading as saved, the unsaved edit on top of it, the save of both together and the reset.
 * The reset answers with a new reading but never touches the draft: what is being typed stays.
 */
export function useCompanyLimitEditor() {
  const { t } = useTranslation('aiAssistantSpendLimits')
  const query = useCompanySpendLimit()
  const save = useSaveCompanySpendLimit()
  const reset = useResetCompanySpendLimit()
  const [draft, setDraft] = useState<CompanyDraft>({})

  const reading = query.data
  const amountText = draft.amount ?? formatAmountText(reading?.amount_usd ?? '')
  const period = draft.period ?? reading?.period ?? 'monthly'
  const isValid = isValidAmountText(amountText)

  // Compared here and not while editing: an edit undone is not an edit
  const isDirty = reading !== undefined && (period !== reading.period || (isValid && amountToPayload(amountText) !== amountToPayload(reading.amount_usd ?? '')))

  function submit() {
    if (!reading || !isValid) return
    const sent = { amount: amountText, period }
    save.mutate(
      { period, amount_usd: amountToPayload(amountText) },
      {
        onSuccess: () => {
          // Only what was sent is cleared: a character typed while the save was running stays
          setDraft((current) => ({
            amount: current.amount === sent.amount ? undefined : current.amount,
            period: current.period === sent.period ? undefined : current.period,
          }))
          toast.success(t('saved'))
        },
        onError: () => toast.error(t('saveError')),
      },
    )
  }

  function resetNow() {
    reset.mutate(undefined, {
      onSuccess: () => toast.success(t('reset.done')),
      onError: () => toast.error(t('reset.error')),
    })
  }

  return {
    reading,
    amountText,
    period,
    isValid,
    isDirty,
    setAmount: (amount: string) => setDraft((current) => ({ ...current, amount })),
    setPeriod: (next: SpendPeriod) => setDraft((current) => ({ ...current, period: next })),
    submit,
    resetNow,
    isSaving: save.isPending,
    isResetting: reset.isPending,
    isLoading: query.isLoading,
    isError: query.isError,
  }
}

export type CompanyLimitEditor = ReturnType<typeof useCompanyLimitEditor>

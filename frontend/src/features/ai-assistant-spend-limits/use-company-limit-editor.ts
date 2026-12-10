import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { amountToPayload, formatAmountText, isValidAmountText } from '@/features/ai-assistant-spend-limits/amount'
import {
  useCompanySpendLimit,
  useResetCompanySpendLimit,
  useSaveCompanySpendLimit,
} from '@/features/ai-assistant-spend-limits/hooks'
import { resetCallbacks, saveCallbacks, unsent } from '@/features/ai-assistant-spend-limits/limit-editor-support'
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

  // Compared here and not while editing: an edit undone is not an edit; an amount that cannot be saved is still one, so leaving with it asks first
  const isDirty =
    reading !== undefined &&
    (period !== reading.period || (draft.amount !== undefined && (!isValid || amountToPayload(amountText) !== amountToPayload(reading.amount_usd ?? ''))))

  function submit() {
    if (!reading || !isValid) return
    const sent = { amount: amountText, period }
    save.mutate(
      { period, amount_usd: amountToPayload(amountText) },
      // Only what was sent is cleared: a character typed while the save was running stays
      saveCallbacks(t, () => setDraft((current) => ({ amount: unsent(current.amount, sent.amount), period: unsent(current.period, sent.period) }))),
    )
  }

  function resetNow() {
    reset.mutate(undefined, resetCallbacks(t))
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

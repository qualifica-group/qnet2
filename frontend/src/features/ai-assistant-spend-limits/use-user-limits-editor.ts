import { useCallback, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { amountToPayload, formatAmountText, isValidAmountText } from '@/features/ai-assistant-spend-limits/amount'
import { useResetUserSpendLimit, useSaveUserSpendLimits, useUserSpendLimits } from '@/features/ai-assistant-spend-limits/hooks'
import { amountErrorId, resetCallbacks, saveCallbacks, unsent } from '@/features/ai-assistant-spend-limits/limit-editor-support'
import type { SpendPeriod, UserSpendLimitRow } from '@/features/ai-assistant-spend-limits/types'
import { ownTextOf } from '@/features/ai-assistant-spend-limits/user-limit-logic'

const NO_ROWS: UserSpendLimitRow[] = []

interface Draft {
  defaultAmount?: string
  period?: SpendPeriod
  /** Own limit as typed, per person; only the people touched. */
  own: Record<number, string>
}

/**
 * The "People" tab state: the reading as saved, the unsaved edits on top of it (general limit, period, own limits of the rows touched),
 * the save of those only and the reset of one row. The reset never touches the edits: what is being typed stays.
 */
export function useUserLimitsEditor() {
  const { t } = useTranslation('aiAssistantSpendLimits')
  const query = useUserSpendLimits()
  const save = useSaveUserSpendLimits()
  const { mutate: resetRow, isPending: isResetting } = useResetUserSpendLimit()
  const [draft, setDraft] = useState<Draft>({ own: {} })

  const reading = query.data
  const rows = reading?.items ?? NO_ROWS
  const defaultText = draft.defaultAmount ?? formatAmountText(reading?.default_amount_usd ?? '')
  const period = draft.period ?? reading?.period ?? 'monthly'

  // Compared here and not while editing: an edit undone is not an edit. Only the people still listed are sent.
  const edited = rows.filter((row) => {
    const text = draft.own[row.id]
    return text !== undefined && (!isValidAmountText(text) || amountToPayload(text) !== amountToPayload(row.amount_usd ?? ''))
  })
  const invalidAmounts = rows.filter((row) => draft.own[row.id] !== undefined && !isValidAmountText(draft.own[row.id])).map((row) => ({ id: amountErrorId(row.id, 'ownText'), name: row.name }))
  const isValid = isValidAmountText(defaultText) && edited.every((row) => isValidAmountText(draft.own[row.id]))
  const isDirty =
    reading !== undefined &&
    (period !== reading.period ||
      (draft.defaultAmount !== undefined && (!isValidAmountText(defaultText) || amountToPayload(defaultText) !== amountToPayload(reading.default_amount_usd ?? ''))) ||
      edited.length > 0)

  // Stable: the columns of the grid depend on them, and new columns at each render would take the focus away from the field
  const setOwn = useCallback((id: number, text: string) => setDraft((current) => ({ ...current, own: { ...current.own, [id]: text } })), [])
  const resetNow = useCallback(
    (id: number) => resetRow(id, resetCallbacks(t)),
    [resetRow, t],
  )

  function submit() {
    if (!reading || !isValid) return
    const sent = { defaultText, period, own: draft.own }
    save.mutate(
      {
        period,
        default_amount_usd: amountToPayload(defaultText),
        items: edited.map((row) => ({ id: row.id, amount_usd: amountToPayload(draft.own[row.id]) })),
      },
      // Only what was sent is cleared: a character typed while the save was running stays
      saveCallbacks(t, () =>
        setDraft((current) => ({
          defaultAmount: unsent(current.defaultAmount, sent.defaultText),
          period: unsent(current.period, sent.period),
          own: Object.fromEntries(Object.entries(current.own).filter(([id, text]) => sent.own[Number(id)] !== text)),
        })),
      ),
    )
  }

  return {
    reading,
    rows,
    defaultText,
    period,
    ownText: (row: UserSpendLimitRow) => ownTextOf(row, draft.own[row.id]),
    setDefault: (text: string) => setDraft((current) => ({ ...current, defaultAmount: text })),
    setPeriod: (next: SpendPeriod) => setDraft((current) => ({ ...current, period: next })),
    setOwn,
    resetNow,
    submit,
    isValid,
    invalidAmounts,
    isDirty,
    isSaving: save.isPending,
    isResetting,
    isLoading: query.isLoading,
    isError: query.isError,
  }
}

export type UserLimitsEditor = ReturnType<typeof useUserLimitsEditor>

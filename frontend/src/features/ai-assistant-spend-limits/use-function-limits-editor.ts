import { useCallback, useMemo, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { amountToPayload, formatAmountText, isValidAmountText } from '@/features/ai-assistant-spend-limits/amount'
import {
  useFunctionSpendLimits,
  useResetFunctionSpendLimit,
  useSaveFunctionSpendLimits,
} from '@/features/ai-assistant-spend-limits/hooks'
import { amountErrorId, functionAmountLabel, resetCallbacks, saveCallbacks, unsent } from '@/features/ai-assistant-spend-limits/limit-editor-support'
import type { FunctionSpendLimitRow, SpendPeriod } from '@/features/ai-assistant-spend-limits/types'

/** The two amounts of a row as typed; a field not touched is absent. */
interface RowDraft {
  amount?: string
  member?: string
}

export interface FunctionLimitRow {
  item: FunctionSpendLimitRow
  amountText: string
  memberText: string
}

const NO_ITEMS: FunctionSpendLimitRow[] = []

const savedText = (amount: string | null) => formatAmountText(amount ?? '')

/**
 * The "Functions" tab state: the reading as saved, the unsaved edits of the rows touched (also of rows the search hides),
 * the save of those rows only and the reset of one row. The reset never touches the drafts: what is being typed stays.
 */
export function useFunctionLimitsEditor() {
  const { t } = useTranslation('aiAssistantSpendLimits')
  const query = useFunctionSpendLimits()
  const save = useSaveFunctionSpendLimits()
  const reset = useResetFunctionSpendLimit()
  const { mutate: resetFunction } = reset
  const [drafts, setDrafts] = useState<Record<number, RowDraft>>({})
  const [periodDraft, setPeriodDraft] = useState<SpendPeriod>()

  const reading = query.data
  const items = reading?.items ?? NO_ITEMS
  const period = periodDraft ?? reading?.period ?? 'monthly'

  const rows = useMemo<FunctionLimitRow[]>(
    () =>
      items.map((item) => ({
        item,
        amountText: drafts[item.id]?.amount ?? savedText(item.amount_usd),
        memberText: drafts[item.id]?.member ?? savedText(item.member_amount_usd),
      })),
    [items, drafts],
  )

  // Compared here and not while editing: an edit undone is not an edit. Only the rows still listed are looked at.
  const edited = rows.filter(
    ({ item, amountText, memberText }) =>
      drafts[item.id] !== undefined &&
      (!isValidAmountText(amountText) ||
        !isValidAmountText(memberText) ||
        amountToPayload(amountText) !== amountToPayload(savedText(item.amount_usd)) ||
        amountToPayload(memberText) !== amountToPayload(savedText(item.member_amount_usd))),
  )
  const invalidAmounts = rows.flatMap(({ item, amountText, memberText }) =>
    (['amountText', 'memberText'] as const)
      .filter((column) => !isValidAmountText(column === 'amountText' ? amountText : memberText))
      .map((column) => ({ id: amountErrorId(item.id, column), name: functionAmountLabel(t, item.name, column) })),
  )
  const isValid = edited.every(({ amountText, memberText }) => isValidAmountText(amountText) && isValidAmountText(memberText))

  // Stable, as the columns of the grid depend on them: new columns at each render would take the focus away from the field
  const setAmount = useCallback((id: number, amount: string) => setDrafts((current) => ({ ...current, [id]: { ...current[id], amount } })), [])
  const setMemberAmount = useCallback((id: number, member: string) => setDrafts((current) => ({ ...current, [id]: { ...current[id], member } })), [])
  const resetNow = useCallback(
    (id: number) => resetFunction(id, resetCallbacks(t)),
    [resetFunction, t],
  )

  function submit() {
    if (!reading || !isValid) return
    const sent = { drafts, period }
    save.mutate(
      {
        period,
        items: edited.map(({ item, amountText, memberText }) => ({
          id: item.id,
          amount_usd: amountToPayload(amountText),
          member_amount_usd: amountToPayload(memberText),
        })),
      },
      // Only what was sent is cleared: a character typed while the save was running stays
      saveCallbacks(t, () => {
        setDrafts((current) => clearSent(current, sent.drafts))
        setPeriodDraft((current) => unsent(current, sent.period))
      }),
    )
  }

  return {
    reading,
    rows,
    period,
    setPeriod: setPeriodDraft,
    setAmount,
    setMemberAmount,
    resetNow,
    resettingId: reset.isPending ? reset.variables : undefined,
    submit,
    isValid,
    invalidAmounts,
    isDirty: reading !== undefined && (period !== reading.period || edited.length > 0),
    isSaving: save.isPending,
    isLoading: query.isLoading,
    isError: query.isError,
  }
}

function clearSent(current: Record<number, RowDraft>, sent: Record<number, RowDraft>): Record<number, RowDraft> {
  const next: Record<number, RowDraft> = {}
  for (const [key, draft] of Object.entries(current)) {
    const id = Number(key)
    const kept: RowDraft = {
      amount: unsent(draft.amount, sent[id]?.amount),
      member: unsent(draft.member, sent[id]?.member),
    }
    if (kept.amount !== undefined || kept.member !== undefined) next[id] = kept
  }
  return next
}

export type FunctionLimitsEditor = ReturnType<typeof useFunctionLimitsEditor>

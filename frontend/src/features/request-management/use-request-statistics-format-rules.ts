import { useMemo, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import {
  fetchFormatRules,
  saveFormatRules,
  type FormatColor,
  type FormatRuleCategory,
  type FormatRuleColumn,
} from '@/features/request-management/format-rules-api'
import {
  duplicateDraft,
  formatRuleColor,
  formatRuleErrors,
  moveDraft,
  newDraft,
  toDraft,
  toRule,
  withCategories,
  type FormatRuleDraft,
  type FormatRuleError,
} from '@/features/request-management/format-rules'
import { requestManagementKeys } from '@/features/request-management/query-keys'
import { useRequestModule } from '@/features/request-management/request-module'
import { apiErrorMessage } from '@/lib/forbidden-message'

/** The rules change rarely: the page reads them once per visit, a save refreshes them. */
const FORMAT_RULES_STALE_TIME_MS = 5 * 60 * 1000

/** The fields of a rule edited one at a time from its own control. */
export type FormatRuleDraftPatch = Partial<Pick<FormatRuleDraft, 'column_key' | 'operator' | 'value' | 'value_to' | 'color'>>

/**
 * Before a save attempt, an empty value is not yet an error (a new rule
 * starts empty); a wrong entry, a reversed range or a column outside the
 * chosen categories already are.
 */
function visibleErrors(rule: FormatRuleDraft, errors: FormatRuleError[], afterSave: boolean): FormatRuleError[] {
  if (afterSave) {
    return errors
  }

  return errors.filter(
    (error) =>
      (error !== 'value' || rule.value.trim() !== '') && (error !== 'valueTo' || rule.value_to.trim() !== ''),
  )
}

function useFormatRulesQuery(enabled: boolean) {
  const module = useRequestModule()

  return useQuery({
    queryKey: requestManagementKeys.reportFormatRules(module.key),
    queryFn: () => fetchFormatRules(module.apiBasePath),
    enabled,
    staleTime: FORMAT_RULES_STALE_TIME_MS,
  })
}

const NO_COLUMNS: FormatRuleColumn[] = []
const NO_CATEGORIES: FormatRuleCategory[] = []
const NO_COLORS: FormatColor[] = []

export type CellFormat = (categoryKey: string, columnKey: string, value: number) => FormatColor | null

const NO_FORMAT: CellFormat = () => null

/**
 * The conditional formatting of the statistics' operator cells (spec 0453):
 * the color of a value of one column in one category, or null. Until the
 * rules load (or if they fail to) no cell is colored.
 */
export function useStatisticsCellFormat(): CellFormat {
  const { data } = useFormatRulesQuery(true)

  return useMemo<CellFormat>(
    () =>
      data && data.rules.length > 0
        ? (categoryKey, columnKey, value) => formatRuleColor(data.rules, data.colors, categoryKey, columnKey, value)
        : NO_FORMAT,
    [data],
  )
}

/**
 * The "Formattazione condizionale" editor (spec 0453 D-1): the rules as an
 * editable draft while the sheet is `open`, their field errors, and `save()`
 * which sends the whole ordered list and refreshes the colored cells.
 */
export function useFormatRulesEditor(open: boolean) {
  const { t, i18n } = useTranslation()
  const module = useRequestModule()
  const queryClient = useQueryClient()
  const query = useFormatRulesQuery(open)
  const [draft, setDraft] = useState<FormatRuleDraft[] | null>(null)
  const [showErrors, setShowErrors] = useState(false)

  const mutation = useMutation({
    mutationFn: (drafts: FormatRuleDraft[]) => saveFormatRules(module.apiBasePath, drafts.map(toRule)),
    onSuccess: (saved) => {
      queryClient.setQueryData(requestManagementKeys.reportFormatRules(module.key), saved)
      setDraft(null)
      setShowErrors(false)
    },
    onError: (error) => {
      toast.error(apiErrorMessage(error, t('requestStatisticsFormatRules.saveError'), i18n))
    },
  })

  const config = query.data
  const savedDrafts = useMemo(() => (config ? config.rules.map(toDraft) : []), [config])
  const rules = draft ?? savedDrafts
  const columns = config?.columns ?? NO_COLUMNS
  const categories = config?.categories ?? NO_CATEGORIES
  const colors = config?.colors ?? NO_COLORS
  const errors = useMemo(
    () => new Map(rules.map((rule) => [rule.id, formatRuleErrors(rule, columns, categories)])),
    [rules, columns, categories],
  )
  const hasErrors = [...errors.values()].some((list) => list.length > 0)

  // Step 1: every edit replaces the draft list, which starts from the saved rules.
  const update = (next: FormatRuleDraft[]) => setDraft(next)
  const patch = (id: string, change: FormatRuleDraftPatch) =>
    update(rules.map((rule) => (rule.id === id ? { ...rule, ...change } : rule)))

  // Step 2: "Salva" refuses a list with errors and shows them on the fields instead.
  const save = async (): Promise<boolean> => {
    if (hasErrors) {
      setShowErrors(true)
      return false
    }
    await mutation.mutateAsync(rules)
    return true
  }

  return {
    isLoading: query.isLoading,
    isError: query.isError,
    isSaving: mutation.isPending,
    isDirty: draft !== null,
    hasErrors,
    columns,
    categories,
    colors,
    maxRules: config?.max_rules ?? 0,
    rules,
    errorsOf: (rule: FormatRuleDraft): FormatRuleError[] => visibleErrors(rule, errors.get(rule.id) ?? [], showErrors),
    add: () => update([newDraft(columns, colors), ...rules]),
    patch,
    setCategories: (id: string, categoryKeys: string[]) =>
      update(rules.map((rule) => (rule.id === id ? withCategories(rule, categoryKeys, columns, categories) : rule))),
    move: (index: number, offset: -1 | 1) => update(moveDraft(rules, index, offset)),
    duplicate: (index: number) => update([...rules.slice(0, index + 1), duplicateDraft(rules[index]), ...rules.slice(index + 1)]),
    remove: (id: string) => update(rules.filter((rule) => rule.id !== id)),
    discard: () => {
      setDraft(null)
      setShowErrors(false)
    },
    save,
  }
}

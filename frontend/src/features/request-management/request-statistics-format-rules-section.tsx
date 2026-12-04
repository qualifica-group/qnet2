import type { ChangeEvent, ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { ArrowDown, ArrowUp, Check, Copy, Plus, Trash2 } from 'lucide-react'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { SearchableMultiSelect } from '@/components/ui/searchable-multi-select'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import {
  FORMAT_OPERATORS,
  type FormatColor,
  type FormatOperator,
} from '@/features/request-management/format-rules-api'
import { columnsForCategories, type FormatRuleDraft } from '@/features/request-management/format-rules'
import type { useFormatRulesEditor } from '@/features/request-management/use-request-statistics-format-rules'
import { cn } from '@/lib/utils'

type FormatRulesEditor = ReturnType<typeof useFormatRulesEditor>

const NOTE_CLASS = 'text-xs text-muted-foreground'
const RULE_CLASS = 'flex flex-col gap-2 rounded-lg border bg-card p-2.5 shadow-sm'
const SENTENCE_CLASS = 'flex flex-wrap items-center gap-1.5 text-xs'
const FIELD_CLASS = 'h-7 bg-card text-xs'
const VALUE_INPUT_CLASS = cn(FIELD_CLASS, 'w-20 px-2 tabular-nums')
/** The text Excel shows in its own preview of a format. */
const PREVIEW_TEXT = 'abcde'

interface ColorPickerProps {
  value: string
  colors: FormatColor[]
  onChange: (key: string) => void
  label: string
}

/** The fixed palette as swatches: one choice, each named for assistive tech. */
function ColorPicker({ value, colors, onChange, label }: ColorPickerProps) {
  const { t } = useTranslation()

  return (
    <div role="radiogroup" aria-label={label} className="flex items-center gap-1">
      {colors.map((color) => {
        const selected = color.key === value
        return (
          <button
            key={color.key}
            type="button"
            role="radio"
            aria-checked={selected}
            aria-label={t(`requestStatisticsFormatRules.colors.${color.key}`, { defaultValue: color.key })}
            title={t(`requestStatisticsFormatRules.colors.${color.key}`, { defaultValue: color.key })}
            onClick={() => onChange(color.key)}
            className={cn(
              'inline-flex size-6 items-center justify-center rounded-md border outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50',
              selected ? 'ring-2 ring-foreground/70' : null,
            )}
            style={{ backgroundColor: color.fill, color: color.text }}
          >
            {selected ? <Check aria-hidden="true" className="size-3.5" /> : null}
          </button>
        )
      })}
    </div>
  )
}

interface FormatRuleRowProps {
  editor: FormatRulesEditor
  rule: FormatRuleDraft
  index: number
}

/** One rule read as a sentence: "Se [colonna] [condizione] [valore] applica [colore] in [categorie]". */
function FormatRuleRow({ editor, rule, index }: FormatRuleRowProps) {
  const { t } = useTranslation()
  const errors = editor.errorsOf(rule)
  const errorId = `${rule.id}-error`
  const describedBy = errors.length > 0 ? errorId : undefined
  const allowed = columnsForCategories(editor.columns, editor.categories, rule.category_keys)
  // A column outside the chosen categories stays listed, so the trigger names what the error is about.
  const columnOptions = allowed.some((column) => column.key === rule.column_key)
    ? allowed
    : [...editor.columns.filter((column) => column.key === rule.column_key), ...allowed]
  const color = editor.colors.find((candidate) => candidate.key === rule.color)
  const ruleLabel = t('requestStatisticsFormatRules.ruleLabel', { position: index + 1 })
  const fieldLabel = (key: string) => `${ruleLabel} - ${t(`requestStatisticsFormatRules.${key}`)}`
  const valueInput = (field: 'value' | 'value_to', invalid: boolean) => (
    <Input
      inputMode="numeric"
      value={rule[field]}
      onChange={(event: ChangeEvent<HTMLInputElement>) => editor.patch(rule.id, { [field]: event.target.value })}
      aria-label={fieldLabel(field === 'value' ? 'value' : 'valueTo')}
      aria-invalid={invalid}
      aria-describedby={invalid ? describedBy : undefined}
      className={VALUE_INPUT_CLASS}
    />
  )

  return (
    <li aria-label={ruleLabel} className={RULE_CLASS}>
      <div className="flex flex-wrap items-start justify-between gap-2">
        <div className={SENTENCE_CLASS}>
          <span className="font-medium">{t('requestStatisticsFormatRules.if')}</span>
          <Select value={rule.column_key} onValueChange={(column_key) => editor.patch(rule.id, { column_key })}>
            <SelectTrigger
              size="sm"
              aria-label={fieldLabel('column')}
              aria-invalid={errors.includes('column')}
              aria-describedby={errors.includes('column') ? describedBy : undefined}
              className={cn(FIELD_CLASS, 'w-auto max-w-60')}
            >
              <SelectValue />
            </SelectTrigger>
            <SelectContent>
              {columnOptions.map((column) => (
                <SelectItem key={column.key} value={column.key} className="text-xs">
                  {column.label}
                </SelectItem>
              ))}
            </SelectContent>
          </Select>
          <Select
            value={rule.operator}
            onValueChange={(operator) => editor.patch(rule.id, { operator: operator as FormatOperator })}
          >
            <SelectTrigger size="sm" aria-label={fieldLabel('operator')} className={cn(FIELD_CLASS, 'w-auto')}>
              <SelectValue />
            </SelectTrigger>
            <SelectContent>
              {FORMAT_OPERATORS.map((operator) => (
                <SelectItem key={operator} value={operator} className="text-xs">
                  {t(`requestStatisticsFormatRules.operators.${operator}`)}
                </SelectItem>
              ))}
            </SelectContent>
          </Select>
          {valueInput('value', errors.includes('value'))}
          {rule.operator === 'between' ? (
            <>
              <span>{t('requestStatisticsFormatRules.and')}</span>
              {valueInput('value_to', errors.includes('valueTo') || errors.includes('range'))}
            </>
          ) : null}
        </div>
        <span
          aria-hidden="true"
          title={t('requestStatisticsFormatRules.preview')}
          className="inline-flex h-7 min-w-20 items-center justify-center rounded-md border px-3 text-xs font-medium"
          style={color ? { backgroundColor: color.fill, color: color.text } : undefined}
        >
          {PREVIEW_TEXT}
        </span>
      </div>

      <div className={SENTENCE_CLASS}>
        <span className="font-medium">{t('requestStatisticsFormatRules.apply')}</span>
        <ColorPicker
          value={rule.color}
          colors={editor.colors}
          onChange={(key) => editor.patch(rule.id, { color: key })}
          label={fieldLabel('colorLabel')}
        />
        <span className="font-medium">{t('requestStatisticsFormatRules.in')}</span>
        <SearchableMultiSelect
          className="min-h-7 w-auto min-w-40 flex-1 bg-card"
          aria-label={fieldLabel('categories')}
          options={editor.categories.map((category) => ({
            value: category.key,
            label: category.label,
            parentValue: category.parent_key,
          }))}
          value={rule.category_keys}
          onChange={(keys) => editor.setCategories(rule.id, keys)}
          labels={{
            placeholder: t('requestStatisticsFormatRules.categoryPicker.placeholder'),
            allSelected: t('requestStatisticsFormatRules.categoryPicker.allSelected'),
            searchPlaceholder: t('requestStatisticsFormatRules.categoryPicker.searchPlaceholder'),
            selectAll: t('requestStatisticsFormatRules.categoryPicker.selectAll'),
            noMatch: t('requestStatisticsFormatRules.categoryPicker.noMatch'),
            clear: t('requestStatisticsFormatRules.categoryPicker.clear'),
            count: (selected, total) => t('requestStatisticsFormatRules.categoryPicker.count', { selected, total }),
            includeChildrenHint: t('requestStatisticsFormatRules.categoryPicker.includeChildrenHint'),
          }}
        />
        <div className="ml-auto flex items-center gap-0.5">
          <RuleAction label={t('requestStatisticsFormatRules.actions.moveUp')} disabled={index === 0} onClick={() => editor.move(index, -1)}>
            <ArrowUp aria-hidden="true" />
          </RuleAction>
          <RuleAction
            label={t('requestStatisticsFormatRules.actions.moveDown')}
            disabled={index === editor.rules.length - 1}
            onClick={() => editor.move(index, 1)}
          >
            <ArrowDown aria-hidden="true" />
          </RuleAction>
          <RuleAction
            label={t('requestStatisticsFormatRules.actions.duplicate')}
            disabled={editor.rules.length >= editor.maxRules}
            onClick={() => editor.duplicate(index)}
          >
            <Copy aria-hidden="true" />
          </RuleAction>
          <RuleAction label={t('requestStatisticsFormatRules.actions.remove')} onClick={() => editor.remove(rule.id)}>
            <Trash2 aria-hidden="true" className="text-destructive" />
          </RuleAction>
        </div>
      </div>

      {errors.length > 0 ? (
        <p id={errorId} role="alert" className="text-xs text-destructive">
          {errors.map((error) => t(`requestStatisticsFormatRules.errors.${error}`)).join(' ')}
        </p>
      ) : null}
    </li>
  )
}

interface RuleActionProps {
  label: string
  disabled?: boolean
  onClick: () => void
  children: ReactNode
}

function RuleAction({ label, disabled, onClick, children }: RuleActionProps) {
  return (
    <Button type="button" size="icon-xs" variant="ghost" aria-label={label} title={label} disabled={disabled} onClick={onClick}>
      {children}
    </Button>
  )
}

export interface FormatRulesSectionProps {
  editor: FormatRulesEditor
}

/**
 * "Formattazione condizionale" (spec 0453 D-1): the ordered rules, a new one
 * added on top, each a sentence with its own preview; the first matching rule
 * from the top colors a cell, as in Excel.
 */
export function FormatRulesSection({ editor }: FormatRulesSectionProps) {
  const { t } = useTranslation()
  const full = editor.rules.length >= editor.maxRules

  return (
    <>
      {editor.isError ? (
        <p role="alert" className="text-sm text-destructive">
          {t('requestStatisticsFormatRules.loadError')}
        </p>
      ) : null}

      <div className="flex flex-wrap items-start justify-between gap-2">
        <p className={cn(NOTE_CLASS, 'min-w-0 flex-1')}>{t('requestStatisticsFormatRules.intro')}</p>
        <Button type="button" size="sm" className="h-7 text-xs" disabled={editor.isLoading || full} onClick={editor.add}>
          <Plus aria-hidden="true" className="size-3.5" />
          {t('requestStatisticsFormatRules.add')}
        </Button>
      </div>
      {full ? <p className={NOTE_CLASS}>{t('requestStatisticsFormatRules.maxReached', { count: editor.maxRules })}</p> : null}

      {!editor.isLoading && !editor.isError && editor.rules.length === 0 ? (
        <p className={NOTE_CLASS}>{t('requestStatisticsFormatRules.empty')}</p>
      ) : null}

      {editor.rules.length > 0 ? (
        <>
          <ol aria-label={t('requestStatisticsFormatRules.listLabel')} className="flex flex-col gap-2">
            {editor.rules.map((rule, index) => (
              <FormatRuleRow key={rule.id} editor={editor} rule={rule} index={index} />
            ))}
          </ol>
          <p className={NOTE_CLASS}>{t('requestStatisticsFormatRules.priorityNote')}</p>
        </>
      ) : null}
    </>
  )
}

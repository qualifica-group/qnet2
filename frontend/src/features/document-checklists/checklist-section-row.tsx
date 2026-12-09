import { useTranslation } from 'react-i18next'
import { useFormContext } from 'react-hook-form'
import { ArrowDown, ArrowUp, CornerDownRight, Trash2 } from 'lucide-react'
import { Button } from '@/components/ui/button'
import { FormControl, FormField, FormItem, FormLabel, FormMessage } from '@/components/ui/form'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import { sectionPath } from '@/features/document-checklists/checklist-section-tree'
import type {
  DocumentChecklistFormValues,
  DocumentChecklistSectionFormValues,
} from '@/features/document-checklists/document-checklist-schema'
import { cn } from '@/lib/utils'

const ICON_BUTTON_CLASS = 'size-7 bg-card'
/** Radix Select forbids an empty item value, so "first level" travels as this sentinel. */
const FIRST_LEVEL_OPTION = '__first_level__'
/** Left indent per level (static classes so Tailwind keeps them); level 1 has none. */
const INDENT_CLASSES = ['', 'ml-4', 'ml-8', 'ml-12']

export interface SectionRowProps {
  index: number
  section: DocumentChecklistSectionFormValues
  sections: DocumentChecklistSectionFormValues[]
  depth: number
  itemCount: number
  parentOptions: DocumentChecklistSectionFormValues[]
  canMoveUp: boolean
  canMoveDown: boolean
  canAddChild: boolean
  onMove: (offset: -1 | 1) => void
  onAddChild: () => void
  onParentChange: (parentKey: string | null) => void
  onRemove: () => void
}

/** One group: path, name and description, parent select, how many items use it, move, add subgroup and delete. */
export function SectionRow({
  index,
  section,
  sections,
  depth,
  itemCount,
  parentOptions,
  canMoveUp,
  canMoveDown,
  canAddChild,
  onMove,
  onAddChild,
  onParentChange,
  onRemove,
}: SectionRowProps) {
  const { t } = useTranslation()
  const { control } = useFormContext<DocumentChecklistFormValues>()
  const heading = t('documentChecklists.section.heading', { position: index + 1 })
  const label = (action: string) => `${action}: ${heading}`
  const nameOf = (node: DocumentChecklistSectionFormValues) =>
    node.name.trim() || t('documentChecklists.section.heading', { position: sections.indexOf(node) + 1 })
  const parentId = `section-parent-${section.key}`

  return (
    <li className={cn('rounded-lg border bg-card p-3', INDENT_CLASSES[depth - 1])}>
      <div className="mb-2 flex items-center gap-1.5">
        <div className="min-w-0 flex-1">
          <h4 className="truncate text-sm font-semibold">{heading}</h4>
          {depth > 1 ? (
            <p className="truncate text-xs text-muted-foreground">
              {t('documentChecklists.section.level', { level: depth })}: {sectionPath(sections, section.key, nameOf)}
            </p>
          ) : null}
        </div>
        <span className="text-xs text-muted-foreground">{t('documentChecklists.section.itemCount', { count: itemCount })}</span>
        <Button
          type="button"
          variant="outline"
          size="icon"
          className={ICON_BUTTON_CLASS}
          aria-label={label(t('documentChecklists.actions.moveUp'))}
          disabled={!canMoveUp}
          onClick={() => onMove(-1)}
        >
          <ArrowUp className="size-3.5" aria-hidden="true" />
        </Button>
        <Button
          type="button"
          variant="outline"
          size="icon"
          className={ICON_BUTTON_CLASS}
          aria-label={label(t('documentChecklists.actions.moveDown'))}
          disabled={!canMoveDown}
          onClick={() => onMove(1)}
        >
          <ArrowDown className="size-3.5" aria-hidden="true" />
        </Button>
        <Button
          type="button"
          variant="outline"
          size="icon"
          className={cn(ICON_BUTTON_CLASS, 'text-destructive')}
          aria-label={label(t('documentChecklists.actions.removeSection'))}
          onClick={onRemove}
        >
          <Trash2 className="size-3.5" aria-hidden="true" />
        </Button>
      </div>
      <div className="grid grid-cols-1 gap-3 @lg:grid-cols-2">
        <FormField
          control={control}
          name={`sections.${index}.name`}
          render={({ field }) => (
            <FormItem className="gap-1">
              <FormLabel required className="text-xs">
                {t('documentChecklists.section.name')}
              </FormLabel>
              <FormControl>
                <Input {...field} className="h-8" />
              </FormControl>
              <FormMessage className="text-xs" />
            </FormItem>
          )}
        />
        <FormField
          control={control}
          name={`sections.${index}.description`}
          render={({ field }) => (
            <FormItem className="gap-1">
              <FormLabel className="text-xs">{t('documentChecklists.section.description')}</FormLabel>
              <FormControl>
                <Input {...field} className="h-8" />
              </FormControl>
              <FormMessage className="text-xs" />
            </FormItem>
          )}
        />
        <div className="flex flex-col gap-1">
          <Label htmlFor={parentId} className="text-xs">
            {t('documentChecklists.section.parent')}
          </Label>
          <Select
            value={section.parent_key ?? FIRST_LEVEL_OPTION}
            onValueChange={(value) => onParentChange(value === FIRST_LEVEL_OPTION ? null : value)}
          >
            <SelectTrigger id={parentId} aria-label={label(t('documentChecklists.section.parent'))} className="h-8 w-full text-sm">
              <SelectValue />
            </SelectTrigger>
            <SelectContent>
              <SelectItem value={FIRST_LEVEL_OPTION}>{t('documentChecklists.section.firstLevel')}</SelectItem>
              {parentOptions.map((option) => (
                <SelectItem key={option.key} value={option.key}>
                  {sectionPath(sections, option.key, nameOf)}
                </SelectItem>
              ))}
            </SelectContent>
          </Select>
        </div>
        <div className="flex items-end">
          <Button
            type="button"
            variant="secondary"
            size="sm"
            aria-label={label(t('documentChecklists.actions.addSubsection'))}
            disabled={!canAddChild}
            onClick={onAddChild}
          >
            <CornerDownRight className="size-3.5" aria-hidden="true" />
            {t('documentChecklists.actions.addSubsection')}
          </Button>
        </div>
      </div>
    </li>
  )
}

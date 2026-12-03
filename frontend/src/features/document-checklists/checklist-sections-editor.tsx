import { useTranslation } from 'react-i18next'
import { useFormContext } from 'react-hook-form'
import { Plus } from 'lucide-react'
import { Button } from '@/components/ui/button'
import { SectionRow } from '@/features/document-checklists/checklist-section-row'
import { sectionDepth } from '@/features/document-checklists/checklist-section-tree'
import { CHECKLIST_MAX_SECTIONS, type DocumentChecklistFormValues } from '@/features/document-checklists/document-checklist-schema'
import { useChecklistSections } from '@/features/document-checklists/use-checklist-sections'

/** The "Gruppi di documenti" card body (specs 0427, 0442): groups and subgroups up to 4 levels, listed in tree order. */
export function ChecklistSectionsEditor() {
  const { t } = useTranslation()
  const { control, setValue, formState } = useFormContext<DocumentChecklistFormValues>()
  const editor = useChecklistSections(control, setValue)
  const { sections } = editor
  const listError = formState.errors.sections?.root?.message ?? formState.errors.sections?.message

  return (
    <div className="flex flex-col gap-3">
      <p className="text-xs text-muted-foreground">{t('documentChecklists.section.help')}</p>
      {sections.length === 0 ? (
        <p className="rounded-md border border-dashed px-3 py-4 text-center text-sm text-muted-foreground">
          {t('documentChecklists.section.emptyList')}
        </p>
      ) : (
        <ol className="flex flex-col gap-3">
          {sections.map((section, index) => (
            <SectionRow
              key={section.key}
              index={index}
              section={section}
              sections={sections}
              depth={sectionDepth(sections, section.key)}
              itemCount={editor.itemCount(section.key)}
              parentOptions={editor.parentOptions(section.key)}
              canMoveUp={editor.canMove(section.key, -1)}
              canMoveDown={editor.canMove(section.key, 1)}
              canAddChild={editor.canAddChild(section.key)}
              onMove={(offset) => editor.move(section.key, offset)}
              onAddChild={() => editor.addSection(section.key)}
              onParentChange={(parentKey) => editor.setParent(section.key, parentKey)}
              onRemove={() => editor.removeSection(section.key)}
            />
          ))}
        </ol>
      )}
      {listError ? (
        <p role="alert" className="text-sm text-destructive">
          {listError}
        </p>
      ) : null}
      <div className="flex items-center gap-3">
        <Button type="button" variant="secondary" size="sm" onClick={() => editor.addSection(null)} disabled={!editor.canAdd}>
          <Plus className="size-3.5" aria-hidden="true" />
          {t('documentChecklists.actions.addSection')}
        </Button>
        {editor.canAdd ? null : (
          <span className="text-xs text-muted-foreground">
            {t('documentChecklists.section.maxReached', { max: CHECKLIST_MAX_SECTIONS })}
          </span>
        )}
      </div>
    </div>
  )
}

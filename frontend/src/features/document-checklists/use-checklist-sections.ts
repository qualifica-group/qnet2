import { useFieldArray, useWatch, type Control, type UseFormSetValue } from 'react-hook-form'
import {
  addSectionNode,
  allowedParents,
  hasSiblingAt,
  moveSectionAmongSiblings,
  removeSectionBranch,
  reparentSection,
  sectionDepth,
} from '@/features/document-checklists/checklist-section-tree'
import { buildDefaultSection, NO_SECTION_KEY } from '@/features/document-checklists/document-checklist-form-values'
import {
  CHECKLIST_MAX_SECTION_DEPTH,
  CHECKLIST_MAX_SECTIONS,
  type DocumentChecklistFormValues,
  type DocumentChecklistSectionFormValues,
} from '@/features/document-checklists/document-checklist-schema'

/**
 * Groups of the checklist form (specs 0427, 0452): the form array is always kept
 * in tree order, so row N is the Nth group of the depth-first list. Items
 * reference a group by its client `key`; removing a group removes its branch and
 * sends the items of the whole branch back to "no group".
 */
export function useChecklistSections(
  control: Control<DocumentChecklistFormValues>,
  setValue: UseFormSetValue<DocumentChecklistFormValues>,
) {
  const { fields, replace } = useFieldArray({ control, name: 'sections' })
  const watched = useWatch({ control, name: 'sections' })
  const items = useWatch({ control, name: 'items' })
  // useWatch can lag one render behind the field array right after a replace.
  const sections: DocumentChecklistSectionFormValues[] = watched.length === fields.length ? watched : fields

  const itemCount = (key: string) => items.filter((item) => item.section_key === key).length

  const removeSection = (key: string) => {
    const { remaining, removed } = removeSectionBranch(sections, key)
    items.forEach((item, itemIndex) => {
      if (removed.has(item.section_key)) {
        setValue(`items.${itemIndex}.section_key`, NO_SECTION_KEY, { shouldDirty: true })
      }
    })
    replace(remaining)
  }

  const addSection = (parentKey: string | null) =>
    replace(addSectionNode(sections, { ...buildDefaultSection(), parent_key: parentKey }))

  return {
    sections,
    canAdd: sections.length < CHECKLIST_MAX_SECTIONS,
    canAddChild: (key: string) =>
      sections.length < CHECKLIST_MAX_SECTIONS && sectionDepth(sections, key) < CHECKLIST_MAX_SECTION_DEPTH,
    itemCount,
    addSection,
    removeSection,
    parentOptions: (key: string) => allowedParents(sections, key, CHECKLIST_MAX_SECTION_DEPTH),
    setParent: (key: string, parentKey: string | null) => replace(reparentSection(sections, key, parentKey)),
    canMove: (key: string, offset: -1 | 1) => hasSiblingAt(sections, key, offset),
    move: (key: string, offset: -1 | 1) => replace(moveSectionAmongSiblings(sections, key, offset)),
  }
}

import type { DocumentRequest, DocumentRequestItem } from '@/features/document-requests/types'

export interface DocumentRequestGroup {
  key: string
  name: string
  items: DocumentRequestItem[]
  children: DocumentRequestGroup[]
}

/** Total items of a group and its subgroups: an empty branch is not shown. */
export function branchItemCount(group: DocumentRequestGroup): number {
  return group.items.length + group.children.reduce((total, child) => total + branchItemCount(child), 0)
}

/** Sections as a tree (spec 0452): a section whose parent is missing counts as first level; branches without items are dropped. */
export function buildGroupTree(request: DocumentRequest): DocumentRequestGroup[] {
  const nodes: DocumentRequestGroup[] = request.sections.map((section, index) => ({
    key: `section-${index}`,
    name: section.name,
    items: request.items.filter((item) => item.section_index === index),
    children: [],
  }))
  const roots: DocumentRequestGroup[] = []
  request.sections.forEach((section, index) => {
    const parent = section.parent_index === null ? undefined : nodes[section.parent_index]
    if (parent === undefined || section.parent_index === index) {
      roots.push(nodes[index])
    } else {
      parent.children.push(nodes[index])
    }
  })
  return roots.filter((group) => branchItemCount(group) > 0)
}

/** Items whose section is missing or unknown: shown under "Nessun gruppo", last. */
export function ungroupedItems(request: DocumentRequest): DocumentRequestItem[] {
  return request.items.filter((item) => item.section_index === null || request.sections[item.section_index] === undefined)
}

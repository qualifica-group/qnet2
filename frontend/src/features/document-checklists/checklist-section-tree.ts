/**
 * Pure tree logic of the checklist groups (spec 0442). A group points at its
 * parent by the client `key`; the form array and the payload are kept in tree
 * order (depth-first, siblings in the order they have in the array).
 */

export interface SectionNode {
  key: string
  parent_key: string | null
}

export const SECTION_PATH_SEPARATOR = ' › '

function childrenOf<T extends SectionNode>(nodes: T[], parentKey: string | null): T[] {
  return nodes.filter((node) => node.parent_key === parentKey)
}

/** Depth-first order; a node whose parent is missing is treated as first level. */
export function orderSectionTree<T extends SectionNode>(nodes: T[]): T[] {
  const keys = new Set(nodes.map((node) => node.key))
  const ordered: T[] = []
  const visit = (node: T) => {
    ordered.push(node)
    childrenOf(nodes, node.key).forEach(visit)
  }
  nodes.filter((node) => node.parent_key === null || !keys.has(node.parent_key)).forEach(visit)
  return ordered
}

/** Chain of nodes from the first level down to `key` (guarded against cycles). */
function ancestry<T extends SectionNode>(nodes: T[], key: string): T[] {
  const byKey = new Map(nodes.map((node) => [node.key, node]))
  const chain: T[] = []
  let current = byKey.get(key)
  while (current !== undefined && chain.length <= nodes.length) {
    chain.unshift(current)
    current = current.parent_key === null ? undefined : byKey.get(current.parent_key)
  }
  return chain
}

/** 1 for a first-level group. */
export function sectionDepth<T extends SectionNode>(nodes: T[], key: string): number {
  return ancestry(nodes, key).length
}

/** Groups names from the first level to `key`, joined: "A › B". */
export function sectionPath<T extends SectionNode>(nodes: T[], key: string, nameOf: (node: T) => string): string {
  return ancestry(nodes, key)
    .map(nameOf)
    .join(SECTION_PATH_SEPARATOR)
}

/** `key` plus all its descendants. */
export function branchKeys<T extends SectionNode>(nodes: T[], key: string): Set<string> {
  const keys = new Set<string>([key])
  const collect = (parentKey: string) => {
    childrenOf(nodes, parentKey).forEach((child) => {
      if (!keys.has(child.key)) {
        keys.add(child.key)
        collect(child.key)
      }
    })
  }
  collect(key)
  return keys
}

/** Levels of the branch rooted at `key`: 1 for a group without children. */
export function branchHeight<T extends SectionNode>(nodes: T[], key: string): number {
  const keys = branchKeys(nodes, key)
  return Math.max(...[...keys].map((descendant) => sectionDepth(nodes, descendant))) - sectionDepth(nodes, key) + 1
}

/** Groups that `key` can be moved under: not itself, not its descendants, and without exceeding `maxDepth`. */
export function allowedParents<T extends SectionNode>(nodes: T[], key: string, maxDepth: number): T[] {
  const excluded = branchKeys(nodes, key)
  const height = branchHeight(nodes, key)
  return orderSectionTree(nodes).filter(
    (node) => !excluded.has(node.key) && sectionDepth(nodes, node.key) + height <= maxDepth,
  )
}

/** Appends `node` as the last child of its parent. */
export function addSectionNode<T extends SectionNode>(nodes: T[], node: T): T[] {
  return orderSectionTree([...nodes, node])
}

/** Moves `key` under `parentKey` (null = first level) as its last child. */
export function reparentSection<T extends SectionNode>(nodes: T[], key: string, parentKey: string | null): T[] {
  const moved = nodes.find((node) => node.key === key)
  if (moved === undefined) {
    return nodes
  }
  const rest = nodes.filter((node) => node.key !== key)
  return orderSectionTree([...rest, { ...moved, parent_key: parentKey }])
}

/** Swaps `key` with its previous (-1) or next (1) sibling; the branches follow. */
export function moveSectionAmongSiblings<T extends SectionNode>(nodes: T[], key: string, offset: -1 | 1): T[] {
  const node = nodes.find((candidate) => candidate.key === key)
  if (node === undefined) {
    return nodes
  }
  const siblings = childrenOf(nodes, node.parent_key)
  const target = siblings[siblings.findIndex((sibling) => sibling.key === key) + offset]
  if (target === undefined) {
    return nodes
  }
  const swapped = nodes.map((candidate) => {
    if (candidate.key === key) return target
    if (candidate.key === target.key) return node
    return candidate
  })
  return orderSectionTree(swapped)
}

export function hasSiblingAt<T extends SectionNode>(nodes: T[], key: string, offset: -1 | 1): boolean {
  const node = nodes.find((candidate) => candidate.key === key)
  if (node === undefined) {
    return false
  }
  const siblings = childrenOf(nodes, node.parent_key)
  return siblings[siblings.findIndex((sibling) => sibling.key === key) + offset] !== undefined
}

/** Nodes left after deleting `key` and its descendants, plus the deleted keys. */
export function removeSectionBranch<T extends SectionNode>(nodes: T[], key: string): { remaining: T[]; removed: Set<string> } {
  const removed = branchKeys(nodes, key)
  return { remaining: nodes.filter((node) => !removed.has(node.key)), removed }
}

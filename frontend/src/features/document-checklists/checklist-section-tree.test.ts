import { describe, expect, it } from 'vitest'
import {
  addSectionNode,
  allowedParents,
  branchHeight,
  branchKeys,
  moveSectionAmongSiblings,
  orderSectionTree,
  removeSectionBranch,
  reparentSection,
  sectionDepth,
  sectionPath,
  type SectionNode,
} from '@/features/document-checklists/checklist-section-tree'

const node = (key: string, parent_key: string | null = null): SectionNode & { name: string } => ({ key, parent_key, name: key.toUpperCase() })
const keys = (nodes: SectionNode[]) => nodes.map((n) => n.key)

// a > b > c ; a > d ; e
const TREE = [node('a'), node('e'), node('b', 'a'), node('d', 'a'), node('c', 'b')]

describe('checklist section tree (spec 0448)', () => {
  it('orders depth-first keeping siblings in array order', () => {
    expect(keys(orderSectionTree(TREE))).toEqual(['a', 'b', 'c', 'd', 'e'])
  })

  it('computes depth, path, branch and height', () => {
    expect(sectionDepth(TREE, 'c')).toBe(3)
    expect(sectionPath(TREE, 'c', (n) => (n as { name: string }).name)).toBe('A › B › C')
    expect([...branchKeys(TREE, 'a')].sort()).toEqual(['a', 'b', 'c', 'd'])
    expect(branchHeight(TREE, 'a')).toBe(3)
    expect(branchHeight(TREE, 'e')).toBe(1)
  })

  it('allows as parent neither self, descendants nor groups exceeding the max depth', () => {
    expect(keys(allowedParents(TREE, 'e', 4))).toEqual(['a', 'b', 'c', 'd'])
    expect(keys(allowedParents(TREE, 'e', 3))).toEqual(['a', 'b', 'd'])
    expect(keys(allowedParents(TREE, 'a', 4))).toEqual(['e'])
  })

  it('reparents as last child, adds as last child and swaps among siblings with the branch', () => {
    expect(keys(reparentSection(TREE, 'e', 'a'))).toEqual(['a', 'b', 'c', 'd', 'e'])
    expect(reparentSection(TREE, 'd', 'b').find((n) => n.key === 'd')?.parent_key).toBe('b')
    expect(keys(addSectionNode(orderSectionTree(TREE), node('f', 'b')))).toEqual(['a', 'b', 'c', 'f', 'd', 'e'])
    expect(keys(moveSectionAmongSiblings(orderSectionTree(TREE), 'b', 1))).toEqual(['a', 'd', 'b', 'c', 'e'])
    expect(keys(moveSectionAmongSiblings(orderSectionTree(TREE), 'a', 1))).toEqual(['e', 'a', 'b', 'c', 'd'])
    expect(keys(moveSectionAmongSiblings(orderSectionTree(TREE), 'c', 1))).toEqual(['a', 'b', 'c', 'd', 'e'])
  })

  it('removes a branch and reports the removed keys', () => {
    const { remaining, removed } = removeSectionBranch(TREE, 'b')
    expect(keys(remaining)).toEqual(['a', 'e', 'd'])
    expect([...removed].sort()).toEqual(['b', 'c'])
  })
})

import { describe, expect, it } from 'vitest'
import type { ProductCategoryTreeNode } from '@/features/product-categories/types'
import { categoryIdsUnderRoots, offerCatalogCategoryIds } from '@/features/quotes/offer-root-scope'

function node(id: number, children: ProductCategoryTreeNode[] = []): ProductCategoryTreeNode {
  return { id, name: `C${id}`, children } as unknown as ProductCategoryTreeNode
}

/** ISO (1) > 2 > 3, Gare (10) > 11. */
const TREE = [node(1, [node(2, [node(3)])]), node(10, [node(11)])]

describe('offer root scope (spec 0437 D-7)', () => {
  it('collects every category of the given roots, roots included', () => {
    expect(categoryIdsUnderRoots(TREE, [1])).toEqual([1, 2, 3])
    expect(categoryIdsUnderRoots(TREE, [1, 10])).toEqual([1, 2, 3, 10, 11])
  })

  it("keeps only the opportunity's categories under the roots", () => {
    expect(offerCatalogCategoryIds(TREE, [3, 11], [1])).toEqual([3])
  })

  it('falls back to every category of the roots when the opportunity has none there', () => {
    expect(offerCatalogCategoryIds(TREE, [11], [1])).toEqual([1, 2, 3])
  })

  it('leaves the opportunity categories as they are while the tree is loading', () => {
    expect(offerCatalogCategoryIds([], [3, 11], [1])).toEqual([3, 11])
  })
})

import type { ProductCategoryTreeNode } from '@/features/product-categories/types'
import { rootCategoryIdFor } from '@/features/product-lines/category-tree-scope'

/**
 * Spec 0437 D-7: an existing quote's rows stay under its parent categories
 * (roots). These two scope its catalogue on the cached category tree; the
 * server refuses an out-of-root product either way.
 */

/** Every category id in the subtrees of `rootIds`, the roots included. */
export function categoryIdsUnderRoots(tree: ProductCategoryTreeNode[], rootIds: number[]): number[] {
  const ids: number[] = []
  const collect = (nodes: ProductCategoryTreeNode[]) =>
    nodes.forEach((node) => {
      ids.push(node.id)
      collect(node.children)
    })
  collect(tree.filter((root) => rootIds.includes(root.id)))
  return ids
}

/**
 * The catalogue's default scope for a quote locked to `rootIds`: the
 * opportunity's categories under those roots, or every category of the roots
 * when the opportunity has none there. Unchanged while the tree is loading.
 */
export function offerCatalogCategoryIds(
  tree: ProductCategoryTreeNode[],
  opportunityCategoryIds: number[],
  rootIds: number[],
): number[] {
  if (tree.length === 0) {
    return opportunityCategoryIds
  }
  const underRoots = opportunityCategoryIds.filter((categoryId) => {
    const rootId = rootCategoryIdFor(tree, categoryId)
    return rootId !== null && rootIds.includes(rootId)
  })
  return underRoots.length > 0 ? underRoots : categoryIdsUnderRoots(tree, rootIds)
}

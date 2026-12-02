import { keepPreviousData, useQuery } from '@tanstack/react-query'
import type { AxiosError } from 'axios'
import { apiClient } from '@/api/client'
import type { ApiResponse } from '@/api/types'

/** Every grouping level of the "Albero" (specs 0445, 0447); each module offers its own subset. */
export type TreeDimension =
  | 'business_function'
  | 'parent_category'
  | 'sub_category'
  | 'status'
  | 'company'
  | 'company_site'
  | 'operational_site'
  | 'work_phase'
  | 'workflow_status'
  | 'supervisor'
  | 'commercial'
  | 'commercial_partner'
  | 'reporter'
  | 'registry'

export const TREE_MAX_LEVELS = 5

/** Key of the node gathering the records without a value for its level. */
export const TREE_NONE_KEY = 'none'

/** Server totals of a node or of the whole tree (spec 0447, D-5): a value is integer, null when the actor may not see it. */
export interface TreeTotals {
  count: number
  clients: number
  values: Record<string, number | null>
}

/** One node: `path` steps are `<dimension>:<key>`, the last one being the node's own. */
export interface TreeNode extends TreeTotals {
  path: string[]
  label: string | null
}

export interface TreeData {
  levels: TreeDimension[]
  generated_at: string
  total: TreeTotals
  nodes: TreeNode[]
}

/** A popup row: the module decides its fields, `id` is always there. */
export interface TreeRecord {
  id: number
  [field: string]: unknown
}

export interface TreeRecords {
  records: TreeRecord[]
}

function parentCategoryParam(parentCategoryId: number | null) {
  return parentCategoryId === null ? {} : { parent_category: parentCategoryId }
}

export function treeQueryKey(domain: string, levels: readonly TreeDimension[], parentCategoryId: number | null) {
  return [domain, 'tree', levels, parentCategoryId] as const
}

/** The tree of the chosen levels; the previous one stays on screen while a new combination loads. */
export function useTree(domain: string, levels: readonly TreeDimension[], parentCategoryId: number | null) {
  return useQuery<TreeData, AxiosError>({
    queryKey: treeQueryKey(domain, levels, parentCategoryId),
    queryFn: async () => {
      const { data } = await apiClient.get<ApiResponse<TreeData>>(`/${domain}/tree`, {
        params: { levels, ...parentCategoryParam(parentCategoryId) },
      })
      return data.data
    },
    enabled: levels.length > 0,
    placeholderData: keepPreviousData,
  })
}

/** The records of the node whose popup is open (`path` null = closed; empty = the Totale row). */
export function useTreeRecords(domain: string, path: readonly string[] | null, parentCategoryId: number | null) {
  return useQuery<TreeRecords, AxiosError>({
    queryKey: [domain, 'tree', 'records', path ?? [], parentCategoryId],
    queryFn: async () => {
      const { data } = await apiClient.get<ApiResponse<TreeRecords>>(`/${domain}/tree/records`, {
        params: { path: path ?? [], ...parentCategoryParam(parentCategoryId) },
      })
      return data.data
    },
    enabled: path !== null,
  })
}

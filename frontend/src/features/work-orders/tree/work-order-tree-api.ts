import { keepPreviousData, useQuery } from '@tanstack/react-query'
import type { AxiosError } from 'axios'
import { apiClient } from '@/api/client'
import type { ApiResponse } from '@/api/types'
import { WORK_ORDERS_DOMAIN } from '@/features/work-orders/api'

/** The grouping levels of the Albero (spec 0445, D-1; categories, sites and the offer's referents added 2026-12-01), in the menu order. */
export const WORK_ORDER_TREE_DIMENSIONS = [
  'business_function',
  'parent_category',
  'sub_category',
  'company',
  'company_site',
  'operational_site',
  'work_phase',
  'workflow_status',
  'supervisor',
  'commercial',
  'commercial_partner',
  'reporter',
  'registry',
] as const

export type WorkOrderTreeDimension = (typeof WORK_ORDER_TREE_DIMENSIONS)[number]

export const WORK_ORDER_TREE_MAX_LEVELS = 5

/** Key of the node gathering the commesse without a value for its level. */
export const WORK_ORDER_TREE_NONE_KEY = 'none'

/** Server totals of a node or of the whole tree; amounts are integer cents, null when not visible (D-11). */
export interface WorkOrderTreeTotals {
  work_orders: number
  revenue_cents: number | null
  mol_cents: number | null
  collected_cents: number | null
  clients: number
}

/** One node: `path` steps are `<dimension>:<key>`, the last one being the node's own. */
export interface WorkOrderTreeNode extends WorkOrderTreeTotals {
  path: string[]
  label: string | null
}

export interface WorkOrderTree {
  levels: WorkOrderTreeDimension[]
  amounts_visible: boolean
  generated_at: string
  total: WorkOrderTreeTotals
  nodes: WorkOrderTreeNode[]
}

export function workOrderTreeQueryKey(levels: readonly WorkOrderTreeDimension[], parentCategoryId: number | null) {
  return [WORK_ORDERS_DOMAIN, 'tree', levels, parentCategoryId] as const
}

export async function fetchWorkOrderTree(
  levels: readonly WorkOrderTreeDimension[],
  parentCategoryId: number | null,
): Promise<WorkOrderTree> {
  const { data } = await apiClient.get<ApiResponse<WorkOrderTree>>('/work-orders/tree', {
    params: { levels, ...(parentCategoryId === null ? {} : { parent_category: parentCategoryId }) },
  })
  return data.data
}

/** The tree of the chosen levels; the previous one stays on screen while a new combination loads. */
export function useWorkOrderTree(levels: readonly WorkOrderTreeDimension[], parentCategoryId: number | null) {
  return useQuery<WorkOrderTree, AxiosError>({
    queryKey: workOrderTreeQueryKey(levels, parentCategoryId),
    queryFn: () => fetchWorkOrderTree(levels, parentCategoryId),
    enabled: levels.length > 0,
    placeholderData: keepPreviousData,
  })
}

/** One commessa of a node, for the node popup (spec 0445, D-15); amounts null when not visible. */
export interface WorkOrderTreeMember {
  id: number
  code: string
  title: string | null
  client: string | null
  work_phase: string
  workflow_status: string | null
  revenue_cents: number | null
  mol_cents: number | null
  collected_cents: number | null
}

export interface WorkOrderTreeMembers {
  amounts_visible: boolean
  work_orders: WorkOrderTreeMember[]
}

export function workOrderTreeMembersQueryKey(path: readonly string[], parentCategoryId: number | null) {
  return [WORK_ORDERS_DOMAIN, 'tree', 'members', path, parentCategoryId] as const
}

export async function fetchWorkOrderTreeMembers(path: readonly string[], parentCategoryId: number | null): Promise<WorkOrderTreeMembers> {
  const { data } = await apiClient.get<ApiResponse<WorkOrderTreeMembers>>('/work-orders/tree/work-orders', {
    params: { path, ...(parentCategoryId === null ? {} : { parent_category: parentCategoryId }) },
  })
  return data.data
}

/** The commesse of the node whose popup is open (`path` null = closed; empty = the Totale row). */
export function useWorkOrderTreeMembers(path: readonly string[] | null, parentCategoryId: number | null) {
  return useQuery<WorkOrderTreeMembers, AxiosError>({
    queryKey: workOrderTreeMembersQueryKey(path ?? [], parentCategoryId),
    queryFn: () => fetchWorkOrderTreeMembers(path ?? [], parentCategoryId),
    enabled: path !== null,
  })
}

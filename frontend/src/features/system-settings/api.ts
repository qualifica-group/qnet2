import { apiClient } from '@/api/client'
import type { ApiResponse } from '@/api/types'
import type {
  ParentCategoryMenu,
  ParentCategoryMenuEntryPayload,
} from '@/features/system-settings/types'

const PARENT_CATEGORY_MENUS_PATH = '/system-settings/parent-category-menus'

/** GET /api/system-settings/parent-category-menus — super-admin only (server-enforced). */
export async function fetchParentCategoryMenus(): Promise<ParentCategoryMenu[]> {
  const { data } = await apiClient.get<ApiResponse<{ menus: ParentCategoryMenu[] }>>(PARENT_CATEGORY_MENUS_PATH)
  return data.data.menus
}

/** PUT /api/system-settings/parent-category-menus/{module}: the menu's entries in display order. */
export async function saveParentCategoryMenu(
  module: string,
  entries: ParentCategoryMenuEntryPayload[],
): Promise<ParentCategoryMenu> {
  const { data } = await apiClient.put<ApiResponse<{ menu: ParentCategoryMenu }>>(
    `${PARENT_CATEGORY_MENUS_PATH}/${module}`,
    { entries },
  )
  return data.data.menu
}

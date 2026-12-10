import { apiClient } from '@/api/client'
import type { ApiResponse } from '@/api/types'
import type {
  RoleRestrictionsList,
  RoleRestrictionsPayload,
  UserRestrictionsList,
  UserRestrictionsPayload,
} from '@/features/ai-assistant-restrictions/types'

export async function fetchRoleRestrictions(): Promise<RoleRestrictionsList> {
  const { data } = await apiClient.get<ApiResponse<RoleRestrictionsList>>('/ai-assistant/restrictions/roles')
  return data.data
}

/** Saves the changed rows, all or nothing; the answer is the whole list, as the read. */
export async function saveRoleRestrictions(payload: RoleRestrictionsPayload): Promise<RoleRestrictionsList> {
  const { data } = await apiClient.put<ApiResponse<RoleRestrictionsList>>('/ai-assistant/restrictions/roles', payload)
  return data.data
}

export async function fetchUserRestrictions(): Promise<UserRestrictionsList> {
  const { data } = await apiClient.get<ApiResponse<UserRestrictionsList>>('/ai-assistant/restrictions/users')
  return data.data
}

export async function saveUserRestrictions(payload: UserRestrictionsPayload): Promise<UserRestrictionsList> {
  const { data } = await apiClient.put<ApiResponse<UserRestrictionsList>>('/ai-assistant/restrictions/users', payload)
  return data.data
}

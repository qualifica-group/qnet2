import { apiClient } from '@/api/client'
import type { ApiResponse } from '@/api/types'
import type {
  CompanySpendLimit,
  CompanySpendLimitPayload,
  FunctionSpendLimitRow,
  FunctionSpendLimits,
  FunctionSpendLimitsPayload,
  UserSpendLimitRow,
  UserSpendLimits,
  UserSpendLimitsPayload,
} from '@/features/ai-assistant-spend-limits/types'

const BASE = '/ai-assistant/spend-limits'

export async function fetchCompanySpendLimit(): Promise<CompanySpendLimit> {
  const { data } = await apiClient.get<ApiResponse<CompanySpendLimit>>(`${BASE}/company`)
  return data.data
}

/** The answer is the whole reading, as the GET. */
export async function saveCompanySpendLimit(payload: CompanySpendLimitPayload): Promise<CompanySpendLimit> {
  const { data } = await apiClient.put<ApiResponse<CompanySpendLimit>>(`${BASE}/company`, payload)
  return data.data
}

/** Only the company answer is the whole reading: the other two answer with the row. */
export async function resetCompanySpendLimit(): Promise<CompanySpendLimit> {
  const { data } = await apiClient.post<ApiResponse<CompanySpendLimit>>(`${BASE}/company/reset`)
  return data.data
}

export async function fetchFunctionSpendLimits(): Promise<FunctionSpendLimits> {
  const { data } = await apiClient.get<ApiResponse<FunctionSpendLimits>>(`${BASE}/functions`)
  return data.data
}

export async function saveFunctionSpendLimits(payload: FunctionSpendLimitsPayload): Promise<FunctionSpendLimits> {
  const { data } = await apiClient.put<ApiResponse<FunctionSpendLimits>>(`${BASE}/functions`, payload)
  return data.data
}

export async function resetFunctionSpendLimit(id: number): Promise<FunctionSpendLimitRow> {
  const { data } = await apiClient.post<ApiResponse<FunctionSpendLimitRow>>(`${BASE}/functions/${id}/reset`)
  return data.data
}

export async function fetchUserSpendLimits(): Promise<UserSpendLimits> {
  const { data } = await apiClient.get<ApiResponse<UserSpendLimits>>(`${BASE}/users`)
  return data.data
}

export async function saveUserSpendLimits(payload: UserSpendLimitsPayload): Promise<UserSpendLimits> {
  const { data } = await apiClient.put<ApiResponse<UserSpendLimits>>(`${BASE}/users`, payload)
  return data.data
}

export async function resetUserSpendLimit(id: number): Promise<UserSpendLimitRow> {
  const { data } = await apiClient.post<ApiResponse<UserSpendLimitRow>>(`${BASE}/users/${id}/reset`)
  return data.data
}

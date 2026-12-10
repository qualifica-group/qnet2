import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import type { AxiosError } from 'axios'
import { fetchRoleRestrictions, saveRoleRestrictions } from '@/features/ai-assistant-restrictions/api'
import type { RoleRestrictionsList, RoleRestrictionsPayload } from '@/features/ai-assistant-restrictions/types'

export const aiRestrictionKeys = {
  roles: ['ai-assistant-restrictions', 'roles'] as const,
}

export function useRoleRestrictions() {
  return useQuery<RoleRestrictionsList, AxiosError>({
    queryKey: aiRestrictionKeys.roles,
    queryFn: fetchRoleRestrictions,
  })
}

export function useSaveRoleRestrictions() {
  const queryClient = useQueryClient()

  return useMutation<RoleRestrictionsList, AxiosError, RoleRestrictionsPayload>({
    mutationFn: saveRoleRestrictions,
    onSuccess: (saved) => queryClient.setQueryData(aiRestrictionKeys.roles, saved),
  })
}

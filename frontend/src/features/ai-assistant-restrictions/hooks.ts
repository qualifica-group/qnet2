import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import type { AxiosError } from 'axios'
import {
  fetchRoleRestrictions,
  fetchUserRestrictions,
  saveRoleRestrictions,
  saveUserRestrictions,
} from '@/features/ai-assistant-restrictions/api'
import type {
  RoleRestrictionsList,
  RoleRestrictionsPayload,
  UserRestrictionsList,
  UserRestrictionsPayload,
} from '@/features/ai-assistant-restrictions/types'

export const aiRestrictionKeys = {
  roles: ['ai-assistant-restrictions', 'roles'] as const,
  users: ['ai-assistant-restrictions', 'users'] as const,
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
    onSuccess: async (saved) => {
      await queryClient.cancelQueries({ queryKey: aiRestrictionKeys.roles })
      queryClient.setQueryData(aiRestrictionKeys.roles, saved)
      // The people inherit from the roles: their list is read again
      void queryClient.invalidateQueries({ queryKey: aiRestrictionKeys.users })
    },
  })
}

export function useUserRestrictions() {
  return useQuery<UserRestrictionsList, AxiosError>({
    queryKey: aiRestrictionKeys.users,
    queryFn: fetchUserRestrictions,
  })
}

export function useSaveUserRestrictions() {
  const queryClient = useQueryClient()

  return useMutation<UserRestrictionsList, AxiosError, UserRestrictionsPayload>({
    mutationFn: saveUserRestrictions,
    onSuccess: async (saved) => {
      // A read asked before the save would replace its answer with the list of before
      await queryClient.cancelQueries({ queryKey: aiRestrictionKeys.users })
      queryClient.setQueryData(aiRestrictionKeys.users, saved)
    },
  })
}

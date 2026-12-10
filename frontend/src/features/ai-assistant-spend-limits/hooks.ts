import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import type { AxiosError } from 'axios'
import {
  fetchCompanySpendLimit,
  fetchFunctionSpendLimits,
  fetchUserSpendLimits,
  resetCompanySpendLimit,
  resetFunctionSpendLimit,
  resetUserSpendLimit,
  saveCompanySpendLimit,
  saveFunctionSpendLimits,
  saveUserSpendLimits,
} from '@/features/ai-assistant-spend-limits/api'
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

export const aiSpendLimitKeys = {
  company: ['ai-assistant-spend-limits', 'company'] as const,
  functions: ['ai-assistant-spend-limits', 'functions'] as const,
  users: ['ai-assistant-spend-limits', 'users'] as const,
}

/** Saves and resets answer with the new reading: in line, so that the oldest answer never arrives after a newer one and brings the old amount back (spec 0458). */
const SPEND_LIMITS_SCOPE = { id: 'ai-assistant-spend-limits' }

export function useCompanySpendLimit() {
  return useQuery<CompanySpendLimit, AxiosError>({ queryKey: aiSpendLimitKeys.company, queryFn: fetchCompanySpendLimit })
}

export function useSaveCompanySpendLimit() {
  const queryClient = useQueryClient()

  return useMutation<CompanySpendLimit, AxiosError, CompanySpendLimitPayload>({
    mutationFn: saveCompanySpendLimit,
    scope: SPEND_LIMITS_SCOPE,
    onSuccess: async (saved) => {
      // A read asked before the save would replace its answer with the reading of before
      await queryClient.cancelQueries({ queryKey: aiSpendLimitKeys.company })
      queryClient.setQueryData(aiSpendLimitKeys.company, saved)
    },
  })
}

export function useResetCompanySpendLimit() {
  const queryClient = useQueryClient()

  return useMutation<CompanySpendLimit, AxiosError, void>({
    mutationFn: resetCompanySpendLimit,
    scope: SPEND_LIMITS_SCOPE,
    onSuccess: async (reading) => {
      await queryClient.cancelQueries({ queryKey: aiSpendLimitKeys.company })
      queryClient.setQueryData(aiSpendLimitKeys.company, reading)
    },
  })
}

export function useFunctionSpendLimits() {
  return useQuery<FunctionSpendLimits, AxiosError>({ queryKey: aiSpendLimitKeys.functions, queryFn: fetchFunctionSpendLimits })
}

export function useSaveFunctionSpendLimits() {
  const queryClient = useQueryClient()

  return useMutation<FunctionSpendLimits, AxiosError, FunctionSpendLimitsPayload>({
    mutationFn: saveFunctionSpendLimits,
    scope: SPEND_LIMITS_SCOPE,
    onSuccess: async (saved) => {
      await queryClient.cancelQueries({ queryKey: aiSpendLimitKeys.functions })
      queryClient.setQueryData(aiSpendLimitKeys.functions, saved)
      // The limit in force of a person depends on the limits of its functions
      void queryClient.invalidateQueries({ queryKey: aiSpendLimitKeys.users })
    },
  })
}

export function useResetFunctionSpendLimit() {
  const queryClient = useQueryClient()

  return useMutation<FunctionSpendLimitRow, AxiosError, number>({
    mutationFn: resetFunctionSpendLimit,
    scope: SPEND_LIMITS_SCOPE,
    onSuccess: async (row) => {
      await queryClient.cancelQueries({ queryKey: aiSpendLimitKeys.functions })
      queryClient.setQueryData<FunctionSpendLimits>(aiSpendLimitKeys.functions, (current) =>
        current && { ...current, items: current.items.map((item) => (item.id === row.id ? row : item)) },
      )
    },
  })
}

export function useUserSpendLimits() {
  return useQuery<UserSpendLimits, AxiosError>({ queryKey: aiSpendLimitKeys.users, queryFn: fetchUserSpendLimits })
}

export function useSaveUserSpendLimits() {
  const queryClient = useQueryClient()

  return useMutation<UserSpendLimits, AxiosError, UserSpendLimitsPayload>({
    mutationFn: saveUserSpendLimits,
    scope: SPEND_LIMITS_SCOPE,
    onSuccess: async (saved) => {
      await queryClient.cancelQueries({ queryKey: aiSpendLimitKeys.users })
      queryClient.setQueryData(aiSpendLimitKeys.users, saved)
    },
  })
}

export function useResetUserSpendLimit() {
  const queryClient = useQueryClient()

  return useMutation<UserSpendLimitRow, AxiosError, number>({
    mutationFn: resetUserSpendLimit,
    scope: SPEND_LIMITS_SCOPE,
    onSuccess: async (row) => {
      await queryClient.cancelQueries({ queryKey: aiSpendLimitKeys.users })
      queryClient.setQueryData<UserSpendLimits>(aiSpendLimitKeys.users, (current) =>
        current && { ...current, items: current.items.map((item) => (item.id === row.id ? row : item)) },
      )
    },
  })
}

import { useMemo } from 'react'
import { useQuery } from '@tanstack/react-query'
import type { AxiosError } from 'axios'
import { useStartExport } from '@/features/exports/use-start-export'
import {
  accountStatementKeys,
  startStatementExport,
  fetchBalances,
  fetchStatement,
  fetchUnassigned,
  toStatementParams,
} from '@/features/account-statements/api'
import type {
  AccountBalances,
  Statement,
  StatementFilters,
  UnassignedList,
} from '@/features/account-statements/types'

export function useBalances(companyId: number | null) {
  return useQuery<AccountBalances, AxiosError>({
    queryKey: accountStatementKeys.balances(companyId),
    queryFn: () => fetchBalances(companyId),
  })
}

export function useUnassigned(companyId: number | null) {
  return useQuery<UnassignedList, AxiosError>({
    queryKey: accountStatementKeys.unassigned(companyId),
    queryFn: () => fetchUnassigned(companyId),
  })
}

/** Statement of one account for the filters; disabled until an account is chosen. */
export function useStatement(accountId: number | null, filters: StatementFilters) {
  const params = useMemo(() => toStatementParams(filters), [filters])
  return useQuery<Statement, AxiosError>({
    queryKey: accountStatementKeys.statement(accountId ?? 0, params),
    queryFn: () => fetchStatement(accountId as number, params),
    enabled: accountId !== null,
  })
}

/** Starts the xlsx export of the current statement (a run: downloaded at once or generated in the background). */
export function useStatementExport(accountId: number | null, filters: StatementFilters) {
  const { start, isStarting } = useStartExport()
  return {
    exportStatement: () => start(() => startStatementExport(accountId as number, toStatementParams(filters))),
    isStarting,
  }
}

/**
 * Filtered, monthly and active-users export orchestration (spec 0122 D-12,
 * AC-039; spec 0444; spec 0465): the three starts go through `useStartExport`
 * (the active-users one with the dashboard filters minus the user), plus the
 * monthly dialog's own draft state (month/year/user, prefilled on open from
 * the current period/selected user, D-12 "la UI sceglie un utente").
 */

import { useCallback, useState } from 'react'
import { useStartExport } from '@/features/exports/use-start-export'
import {
  startActiveUsersTimeEntriesExport,
  startFilteredTimeEntriesExport,
  startMonthlyTimeEntriesExport,
} from '@/features/time-entries/api'
import { parseDateString } from '@/features/time-entries/time-entry-period'
import type {
  ActiveUsersTimeEntriesExportParams,
  FilteredTimeEntriesExportParams,
} from '@/features/time-entries/types'

/** The report of all users takes every dashboard filter but the selected user. */
function withoutUser(params: FilteredTimeEntriesExportParams): ActiveUsersTimeEntriesExportParams {
  const exportParams: FilteredTimeEntriesExportParams = { ...params }
  delete exportParams.user_id
  return exportParams
}

export interface UseTimeEntriesExportOptions {
  filteredParams: FilteredTimeEntriesExportParams
  /** Prefills the monthly dialog's user picker on open (`meta.selected_user`). */
  defaultUserId: number | null
  /** `Y-m-d` the monthly dialog's month/year are derived from on open. */
  anchorDate: string
}

export function useTimeEntriesExport({ filteredParams, defaultUserId, anchorDate }: UseTimeEntriesExportOptions) {
  const [monthlyDialogOpen, setMonthlyDialogOpen] = useState(false)
  const [month, setMonth] = useState(() => new Date().getMonth() + 1)
  const [year, setYear] = useState(() => new Date().getFullYear())
  const [userId, setUserId] = useState<number | null>(null)

  const { start, isStarting } = useStartExport()

  const openMonthlyDialog = useCallback(() => {
    const anchor = parseDateString(anchorDate) ?? new Date()
    setMonth(anchor.getMonth() + 1)
    setYear(anchor.getFullYear())
    setUserId(defaultUserId)
    setMonthlyDialogOpen(true)
  }, [anchorDate, defaultUserId])

  const now = new Date()
  const isFuturePeriod = year > now.getFullYear() || (year === now.getFullYear() && month > now.getMonth() + 1)
  const missingUser = userId === null
  const canSubmitMonthly = !missingUser && !isFuturePeriod && month >= 1 && month <= 12 && year > 0

  return {
    exportFiltered: () => start(() => startFilteredTimeEntriesExport(filteredParams)),
    exportActiveUsers: () => start(() => startActiveUsersTimeEntriesExport(withoutUser(filteredParams))),
    isStarting,
    monthlyDialogOpen,
    openMonthlyDialog,
    closeMonthlyDialog: () => setMonthlyDialogOpen(false),
    month,
    setMonth,
    year,
    setYear,
    userId,
    setUserId,
    isFuturePeriod,
    missingUser,
    canSubmitMonthly,
    submitMonthly: () => {
      start(() => startMonthlyTimeEntriesExport({ month, year, user_ids: userId !== null ? [userId] : undefined }))
      setMonthlyDialogOpen(false)
    },
  }
}

export type UseTimeEntriesExportResult = ReturnType<typeof useTimeEntriesExport>

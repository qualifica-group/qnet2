/**
 * Export options menu of the "Periodo" card (spec 0122 D-12, AC-039): the
 * exports gated by `can_export`/`can_export_monthly` (D-8: "Creatore NO,
 * Admin SI'") and `can_export_active_users` (spec 0444). Renders nothing when
 * no permission is granted, mirroring q-net's `canSeeExportButton` guard.
 */

import { useTranslation } from 'react-i18next'
import { Download } from 'lucide-react'
import { Button } from '@/components/ui/button'
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu'
import { TimeEntriesMonthlyExportDialog } from '@/features/time-entries/dashboard/time-entries-monthly-export-dialog'
import { useTimeEntriesExport } from '@/features/time-entries/dashboard/use-time-entries-export'
import type { FilteredTimeEntriesExportParams } from '@/features/time-entries/types'

interface TimeEntriesExportMenuProps {
  canExport: boolean
  canExportMonthly: boolean
  canExportActiveUsers: boolean
  filteredParams: FilteredTimeEntriesExportParams
  defaultUserId: number | null
  anchorDate: string
}

export function TimeEntriesExportMenu({
  canExport,
  canExportMonthly,
  canExportActiveUsers,
  filteredParams,
  defaultUserId,
  anchorDate,
}: TimeEntriesExportMenuProps) {
  const { t } = useTranslation()
  const exportState = useTimeEntriesExport({ filteredParams, defaultUserId, anchorDate })

  if (!canExport && !canExportMonthly && !canExportActiveUsers) {
    return null
  }

  return (
    <>
      <DropdownMenu>
        <DropdownMenuTrigger asChild>
          <Button aria-label={t('timeEntries.export.menu')} type="button" variant="default" size="icon-sm" className="size-7">
            <Download className="size-3.5" aria-hidden="true" />
          </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end">
          <DropdownMenuItem
            disabled={!canExport || defaultUserId === null || exportState.isExportingFiltered}
            onSelect={() => exportState.exportFiltered()}
          >
            {t('timeEntries.export.filtered')}
          </DropdownMenuItem>
          <DropdownMenuItem disabled={!canExportMonthly} onSelect={() => exportState.openMonthlyDialog()}>
            {t('timeEntries.export.monthly')}
          </DropdownMenuItem>
          {canExportActiveUsers ? (
            <DropdownMenuItem
              disabled={exportState.isExportingActiveUsers}
              onSelect={() => exportState.exportActiveUsers()}
            >
              {t('timeEntries.export.activeUsers')}
            </DropdownMenuItem>
          ) : null}
        </DropdownMenuContent>
      </DropdownMenu>

      <TimeEntriesMonthlyExportDialog state={exportState} />
    </>
  )
}

import { useTranslation } from 'react-i18next'
import { formatUnreadBadgeCount } from '@/features/notifications/use-unread-badge'
import { useExportRunsSummary } from '@/features/exports/runs/use-export-runs-summary'

export interface ReadyExportsBadge {
  /** Raw count of ready, not yet downloaded exports (0 while loading/none). */
  count: number
  /** Compact display text, or `null` when there is nothing to show. */
  label: string | null
  /** Accessible label with the EXACT count, never the capped one. */
  ariaLabel: string
}

/** The sidebar entry's counter, off the polled summary shared with the page. */
export function useReadyExportsBadge(): ReadyExportsBadge {
  const { t } = useTranslation()
  const { data } = useExportRunsSummary()
  const count = data?.ready ?? 0

  return {
    count,
    label: count > 0 ? formatUnreadBadgeCount(count) : null,
    ariaLabel: t('exportRuns.sidebarReadyAriaLabel', { count }),
  }
}

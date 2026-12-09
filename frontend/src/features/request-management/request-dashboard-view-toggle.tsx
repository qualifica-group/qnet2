import { useTranslation } from 'react-i18next'
import { LayoutGrid, Users } from 'lucide-react'
import { REPORT_LAYOUTS, type RequestReportLayout } from '@/features/request-management/report-layout'
import {
  TOOLBAR_OPTION_CLASS,
  TOOLBAR_OPTION_IDLE_CLASS,
  TOOLBAR_OPTION_SELECTED_CLASS,
  TOOLBAR_TRACK_CLASS,
} from '@/features/request-management/request-dashboard-period-presets'
import { cn } from '@/lib/utils'

const VIEW_ICON = { category: LayoutGrid, person: Users } as const

export interface DashboardViewToggleProps {
  value: RequestReportLayout
  onChange: (view: RequestReportLayout) => void
}

/**
 * "Per categoria" / "Per persona" (user request 2026-12-04), in the toolbar
 * beside the one-click periods and drawn like them: plain buttons with
 * `aria-pressed`. The choice also shapes the generated file.
 */
export function DashboardViewToggle({ value, onChange }: DashboardViewToggleProps) {
  const { t } = useTranslation()

  return (
    <div role="group" aria-label={t('requestManagement.dashboard.views.label')} className={TOOLBAR_TRACK_CLASS}>
      {REPORT_LAYOUTS.map((view) => {
        const Icon = VIEW_ICON[view]

        return (
          <button
            key={view}
            type="button"
            aria-pressed={value === view}
            className={cn(TOOLBAR_OPTION_CLASS, value === view ? TOOLBAR_OPTION_SELECTED_CLASS : TOOLBAR_OPTION_IDLE_CLASS)}
            onClick={() => onChange(view)}
          >
            <Icon aria-hidden="true" className="size-3.5" />
            {t(`requestManagement.dashboard.views.${view}`)}
          </button>
        )
      })}
    </div>
  )
}

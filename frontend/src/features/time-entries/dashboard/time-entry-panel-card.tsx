/**
 * Compact card shell of the time-entries dashboard (Periodo, Panoramica,
 * Polso operativo; user requests 2026-12-15): a slim tinted title row with
 * optional actions on the right, a tight body and an optional tinted footer,
 * in the style of the day header.
 */

import type { ReactNode } from 'react'
import { Card } from '@/components/ui/card'
import { cn } from '@/lib/utils'

interface TimeEntryPanelCardProps {
  title: string
  subtitle?: string
  actions?: ReactNode
  footer?: ReactNode
  className?: string
  children: ReactNode
}

export function TimeEntryPanelCard({ title, subtitle, actions, footer, className, children }: TimeEntryPanelCardProps) {
  return (
    <Card className={cn('min-w-0 gap-0 overflow-hidden py-0', className)}>
      <div className="flex min-w-0 items-center gap-2 border-b bg-muted/20 px-3 py-1.5">
        <div className="flex min-w-0 flex-1 flex-wrap items-baseline gap-x-2">
          <h2 className="text-sm font-semibold">{title}</h2>
          {subtitle ? <p className="min-w-0 truncate text-xs text-muted-foreground">{subtitle}</p> : null}
        </div>
        {actions ? <div className="flex shrink-0 items-center gap-1.5">{actions}</div> : null}
      </div>
      <div className="p-2">{children}</div>
      {footer ? <div className="border-t bg-muted/20 px-2 py-1.5">{footer}</div> : null}
    </Card>
  )
}

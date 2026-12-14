import { useTranslation } from 'react-i18next'
import { Badge } from '@/components/ui/badge'
import { BADGE_BASE, BADGE_COLOR_CLASSES } from '@/features/table/cell-renderers'
import { cn } from '@/lib/utils'
import type { WorkOrderWorkPhase } from '@/features/work-orders/types'

/** Badge colour per working phase (spec 0395), the same tokens as the grid's `#[Color]` badges of `WorkOrderWorkPhase`. */
const PHASE_TONES: Record<WorkOrderWorkPhase, { badge: string; dot: string }> = {
  to_plan: { badge: BADGE_COLOR_CLASSES.blue, dot: 'bg-blue-500' },
  in_progress: { badge: BADGE_COLOR_CLASSES.amber, dot: 'bg-amber-500' },
  completed: { badge: BADGE_COLOR_CLASSES.slate, dot: 'bg-slate-500' },
  cancelled: { badge: BADGE_COLOR_CLASSES.red, dot: 'bg-red-500' },
  terminated: { badge: BADGE_COLOR_CLASSES.gray, dot: 'bg-gray-700' },
}

/** Colored pill of a working phase (spec 0395): the detail header's status and the phase history (spec 0459). */
export function WorkOrderPhaseBadge({ phase }: { phase: WorkOrderWorkPhase }) {
  const { t } = useTranslation()
  const tone = PHASE_TONES[phase]
  return (
    <Badge variant="secondary" className={cn(BADGE_BASE, 'gap-1.5', tone.badge)}>
      <span className={cn('size-1.5 shrink-0 rounded-full', tone.dot)} aria-hidden="true" />
      {t(`enums.work_order_work_phase.${phase}`)}
    </Badge>
  )
}

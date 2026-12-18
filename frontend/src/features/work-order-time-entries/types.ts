/** Shapes of `GET /work-orders/{id}/time-entries` (spec 0467 data_contract). Cost keys only with `can_view_cost`. */

export interface WorkOrderTimeEntryRef {
  id: number
  name: string
}

export interface WorkOrderTimeEntryBadge {
  id: number
  name: string
  color: string | null
  icon: string | null
}

export interface WorkOrderTimeEntryFigures {
  minutes: number
  entries_count: number
  cost_cents?: number
  unpriced_minutes?: number
}

export interface WorkOrderTimeEntryTotals extends WorkOrderTimeEntryFigures {
  people_count: number
}

export interface WorkOrderTimeEntryPerson extends WorkOrderTimeEntryFigures {
  user: WorkOrderTimeEntryRef
}

export interface WorkOrderTimeEntry {
  id: number
  date: string
  user: WorkOrderTimeEntryRef
  title: string | null
  task_type: WorkOrderTimeEntryBadge | null
  task_category: WorkOrderTimeEntryBadge | null
  task: { id: number; title: string } | null
  work_order_stage: WorkOrderTimeEntryRef | null
  start_time: string | null
  end_time: string | null
  minutes: number
  notes: string | null
  cost_cents?: number | null
}

export interface WorkOrderTimeEntries {
  can_view_cost: boolean
  totals: WorkOrderTimeEntryTotals
  people: WorkOrderTimeEntryPerson[]
  entries: WorkOrderTimeEntry[]
}

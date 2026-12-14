/**
 * Read-only `work-order-phase-changes` domain (spec 0459 D-5): the phase history of every work order, read from
 * the table API. It has no page: only the column labels are needed.
 */
export const workOrderPhaseChanges = {
  columns: {
    work_order_id: 'Work order ID',
    work_order_code: 'Work order no.',
    work_order_title: 'Work order title',
    from_phase: 'From status',
    to_phase: 'To status',
    changed_at: 'Change date',
    changed_by: 'User',
    origin: 'Origin',
  },
}

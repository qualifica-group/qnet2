import { ExportRunsTable } from '@/features/exports/runs/export-runs-table'

/**
 * "I miei export" (spec 0465 D-8). No `<Can>` gate: every signed-in user sees
 * their OWN runs, self-scoped server-side by the table's `baseQuery()`.
 */
export default function ExportsPage() {
  return (
    <div className="flex flex-1 flex-col gap-6">
      <ExportRunsTable />
    </div>
  )
}

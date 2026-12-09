import { Briefcase, Building, Building2, Handshake, MapPin, UserRound } from 'lucide-react'
import { BooleanBadgeCell, CodeBadgeCell, CurrencyCell, DateCell, RelationCell, StatusBadgeCell } from '@/features/table/rich-cells'
import { UserStackCell } from '@/features/table/user-cell'
import { DateTimeCell } from '@/features/table/cell-renderers'
import type { TableRendererMap } from '@/features/table/renderer-registry'
import { ChatUnreadCell } from '@/features/work-orders/chat-unread-cell'
import { LastNoteCell } from '@/features/work-orders/last-note-cell'
import { RenewalPeriodCell } from '@/features/work-orders/renewal-period-cell'
import { LinePaymentStatusesCell } from '@/features/work-orders/line-payment-statuses-cell'
import { RegistryCell } from '@/features/work-orders/registry-cell'
import { WorkOrderProgressCell } from '@/features/work-orders/work-order-progress-cell'
import { WorkOrderProformaCell, type ProformaTarget } from '@/features/work-orders/work-order-proforma-cell'

/**
 * Custom cell renderers keyed by the backend column `id` (spec 0093
 * `data_contract`). `type`/`status` declare `enumKey` (`work_order_type`/
 * `work_order_work_phase`, confirmed by backend): the generic `DataTable` already
 * renders those via the agnostic `BadgeCell` fallback (`resolveCellRenderer`),
 * localizing through `enums.work_order_type.*`/`enums.work_order_work_phase.*`
 * (`it-enums.ts`/`en-enums.ts`), so they need no entry here. `is_force_closed`
 * is a plain boolean `badge` column with NO `enumKey`/`badges` (backend
 * confirmed): the generic fallback would render an empty cell, so it gets its
 * own `BooleanBadgeCell` (mirrors `contract-statuses`/`payment-methods`
 * `is_active`, shared `common.yes`/`common.no`). `code` renders as a compact
 * monospace badge (mirrors `unitOfMeasureColumnRenderers`); `callback_date`
 * and `start_date` (spec 0096) are date-only columns, like the read-only
 * `contract_expiry_date` (the contract's own expiry); `created_at`/
 * `updated_at` reuse the shared datetime renderer. `supervisors`
 * ("Responsabili", spec 0096) and `participants` ("Partecipanti") are to-many
 * of `{id,name,avatar_url}` and reuse the SAME `UserStackCell` the Offerta's and Opportunita's own
 * `managers` columns render with — no second avatar-stack cell.
 * `registry` (the Anagrafica, `{id, name}` through the quote's opportunity)
 * renders as the same `RelationCell` the Contratti grid uses, like the offer's
 * `commercial`/`commercial_partner`/`reporter` (`{id, name}` Referents), with the
 * Contratti grid's own icons.
 * `work_order_workflow_status` ("Stato lavorazione", spec 0322) is a
 * `{id, name, color}` relation: the shared `StatusBadgeCell`, like the
 * Offerte's `quote_workflow_status`.
 * `title`/`contract_number`/`quote` stay on the AG Grid default text cell.
 * `completion_percentage` (spec 0321 R-6) renders `WorkOrderProgressCell`, a
 * button opening the progress popup: the renderer map is therefore built by a
 * factory taking that handler from `useWorkOrderRowActions`. `proforma_status`
 * (the "€" column, spec 0407) likewise opens the proforma request dialog.
 * `line_payment_statuses` ("Stato pagamento") lists the products' payment
 * statuses, each with its Consulenza/Ente typology badge.
 * `consultancy_amount`/`total_revenue` (legacy "Importo consulenza"/"Totale
 * ricavi") are money, like the Offerte's `revenue_net`.
 * `last_note_at`/`supervisor_last_note_at` (legacy "Ultima Nota"/"U.N.
 * Responsabile") show the note date, its author and text on hover.
 */
export function buildWorkOrderColumnRenderers(
  openProgress: (workOrderId: number) => void,
  openProforma: (target: ProformaTarget) => void,
): TableRendererMap {
  return {
    code: (params) => <CodeBadgeCell {...params} />,
    registry: (params) => <RegistryCell {...params} />,
    commercial: (params) => <RelationCell {...params} icon={Briefcase} />,
    commercial_partner: (params) => <RelationCell {...params} icon={Handshake} />,
    reporter: (params) => <RelationCell {...params} icon={UserRound} />,
    work_order_workflow_status: (params) => <StatusBadgeCell {...params} />,
    is_force_closed: (params) => <BooleanBadgeCell {...params} />,
    callback_date: (params) => <DateCell {...params} />,
    assignment_date: (params) => <DateCell {...params} />,
    start_date: (params) => <DateCell {...params} />,
    contract_expiry_date: (params) => <DateCell {...params} />,
    supervisors: (params) => <UserStackCell {...params} />,
    participants: (params) => <UserStackCell {...params} />,
    completion_percentage: (params) => <WorkOrderProgressCell {...params} onOpen={openProgress} />,
    proforma_status: (params) => <WorkOrderProformaCell {...params} onOpen={openProforma} />,
    line_payment_statuses: (params) => <LinePaymentStatusesCell {...params} />,
    consultancy_amount: (params) => <CurrencyCell {...params} />,
    total_revenue: (params) => <CurrencyCell {...params} />,
    last_note_at: (params) => <LastNoteCell {...params} />,
    supervisor_last_note_at: (params) => <LastNoteCell {...params} />,
    chat_unread_count: (params) => <ChatUnreadCell {...params} />,
    renewal_number: (params) => <RenewalPeriodCell {...params} />,
    created_at: (params) => <DateTimeCell {...params} />,
    updated_at: (params) => <DateTimeCell {...params} />,
    // Spec 0447: the offer's company and sites (`operational_site` is `{id, label}`).
    company: (params) => <RelationCell {...params} icon={Building2} />,
    company_site: (params) => <RelationCell {...params} icon={Building} />,
    operational_site: (params) => <RelationCell {...params} icon={MapPin} />,
  }
}

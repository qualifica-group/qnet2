import { customFields } from './en-custom-fields'
import { costTypes } from './en-cost-types'
import { absences } from './en-absences'

/**
 * Localized labels for backend domain enums. Keyed by the snake_case enum key
 * (config/config.php → form_enums) then by the enum value. The frontend owns
 * these labels; the backend only supplies which values/colors/icons exist.
 *
 * Extracted from `en.ts` to keep that file within the engineering size limits
 * (see `.claude/rules/engineering.md` §6). Public API of `en.ts` is unchanged.
 */
export const enums = {
  // Field type catalogue shared by attributes and custom fields
  // (config/custom-fields.php, not a PHP enum). Aliased to the `customFields`
  // copy so the 13 labels have ONE source; both `type` badge columns declare
  // this enum key, so cell and Set Filter resolve through the same path.
  custom_field_type: customFields.types,
  // Spec 0249: one source with the cost type detail/form (`costTypes.nature`).
  cost_type_nature: costTypes.nature,
  locale: {
    en: 'English',
    it: 'Italiano',
  },
  // How Category Product lines behave on a card (spec 0077). SHORT labels:
  // these are the grid pill and the Set Filter entries, not the form select
  // (which uses an explanatory variant).
  category_management_mode: {
    single: 'Single',
    multiple: 'Multiple',
  },
  // The modules a category branch is used in (spec 0389).
  category_usage_area: {
    all: 'All modules',
    requests: 'Requests / Enrollees',
    opportunities: 'Opportunities / Quotes',
  },
  personal_data_type: {
    individual: 'Individual',
    company: 'Company',
  },
  lead_lifecycle_status: {
    not_associated: 'Not associated',
    associated: 'Associated',
    converted_to_opportunity: 'Converted to opportunity',
  },
  gender: {
    male: 'Male',
    female: 'Female',
  },
  contact_type: {
    phone: 'Phone',
    fax: 'Fax',
    email: 'Email',
    pec: 'Pec',
    website: 'Website',
  },
  notification_level: {
    info: 'Info',
    success: 'Success',
    warning: 'Warning',
    error: 'Error',
  },
  // Read/unread state (spec 0150), derived from `read_at`.
  notification_status: {
    unread: 'Unread',
    read: 'Read',
  },
  // Installment status and derived overdue flag (spec 0197 D-9): single source for cells, column filters and the invoice detail.
  installment_status: {
    unpaid: 'Not collected',
    paid: 'Collected',
  },
  // Payable installment status (spec 0211 D-4) and passive document type.
  write_off_reason: {
    rounding: 'Write-off',
    bad_debt: 'Bad debt',
  },
  invoice_payment_status: {
    paid: 'Paid',
    not_due: 'Not due',
    overdue: 'Overdue',
    seriously_overdue: 'Seriously overdue',
  },
  purchase_installment_status: {
    unpaid: 'Unpaid',
    paid: 'Paid',
  },
  purchase_invoice_type: {
    proforma: 'Proforma',
    invoice: 'Invoice',
    payslip: 'Payslip',
  },
  // Agent commissions (spec 0212): ENASARCO mandate, ledger movement type, recipient role/kind, ledger status.
  enasarco_mandate_type: {
    mono: 'Single-firm',
    pluri: 'Multi-firm',
  },
  commission_accrual_type: {
    ACCRUAL: 'Accrual',
    REVERSAL: 'Reversal',
    ADJUSTMENT: 'Adjustment',
  },
  commission_recipient_role: {
    COMMERCIAL: 'Commercial',
    COMMERCIAL_PARTNER: 'Commercial partner',
    REPORTER: 'Reporter',
    SUPERVISOR: 'Supervisor',
  },
  commission_settlement_status: {
    DRAFT: 'Draft',
    ISSUED: 'Issued',
    DOCUMENT_RECEIVED: 'Document received',
    APPROVED: 'Approved',
    CANCELLED: 'Cancelled',
  },
  commission_recipient_kind: {
    referent: 'Referent',
    user: 'User',
  },
  commission_accrual_status: {
    open: 'Open',
    draft: 'In draft',
    issued: 'Settled',
    settled_externally: 'Settled externally',
  },
  installment_overdue: {
    yes: 'Yes',
    no: 'No',
  },
  // User employment profile (spec 0015).
  relationship_type: {
    employee: 'Employee',
    self_employed: 'Self-employed',
    intern: 'Intern',
    other: 'Other',
  },
  // Working time of a contract condition (spec 0291).
  working_time: {
    full_time: 'Full time',
    part_time: 'Part time',
  },
  employment_status: {
    employed: 'Employed',
    terminated: 'Terminated',
  },
  // Referent contact ambit (spec 0016).
  referent_contact_scope: {
    internal: 'Internal',
    external: 'External',
  },
  // Product classification (spec 0017).
  product_type: {
    SERVICE: 'Service',
    PHYSICAL: 'Physical good',
  },
  // Product usage inside an offer (spec 0142).
  product_usage: {
    SALE: 'Sellable',
    COST: 'Usable as cost',
    INTERNAL: 'Internal use',
  },
  // Stock movement type and stock row status (spec 0307).
  stock_movement_type: {
    LOAD: 'Load',
    UNLOAD: 'Unload',
    TRANSFER: 'Transfer',
    ASSIGN: 'Assignment',
    RETURN: 'Return',
    ADJUSTMENT: 'Adjustment',
  },
  stock_holder: {
    FREE: 'Free',
    ASSIGNED: 'Assigned',
  },
  // Registry convention status (spec 0020).
  agreement_status: {
    negotiating: 'Negotiating',
    rejected: 'Rejected',
    agreed: 'Agreed',
  },
  // Registry size class (spec 0020).
  size_class: {
    micro: 'Micro',
    small: 'Small',
    medium: 'Medium',
    large: 'Large',
  },
  // Absence request status (spec 0278): the badge of the request grids, same labels as `absences.status`.
  absence_request_status: absences.status,
  // Field change request status (spec 0078).
  field_change_request_status: {
    pending: 'Pending',
    approved: 'Approved',
    rejected: 'Rejected',
  },
  // Import run status (import history badge).
  import_status: {
    validating: 'Validating',
    awaiting_confirmation: 'Awaiting confirmation',
    analyzing: 'Analyzing',
    configuring: 'Configuring',
    staging: 'Staging',
    reviewing: 'Reviewing',
    processing: 'Processing',
    completed: 'Completed',
    failed: 'Failed',
  },
  // Work order type (spec 0093), the Work Orders grid's `type` badge column.
  work_order_type: {
    processing: 'Processing',
    project: 'Project',
  },
  // Work order status (spec 0395, the legacy phase): `status` column, tabs and detail badge.
  work_order_work_phase: {
    to_plan: 'To plan',
    in_progress: 'In progress',
    completed: 'Completed',
    cancelled: 'Cancelled',
    terminated: 'Terminated',
  },
  // Where a work order phase change comes from (spec 0459 D-2), shown in the "Status history" and in the domain filter.
  work_order_phase_change_origin: {
    app: 'Recorded by QNet',
    recovered: 'Recovered from the change log',
    legacy_log: 'Previous QNet history',
    legacy_date: 'Previous QNet date',
  },
  // Work order proforma state (spec 0407), filter values of the "€" column.
  work_order_proforma_status: {
    none: 'Not requested',
    pending: 'Requested',
    issued: 'Issued',
  },
  // Task table advanced filters (spec 0147), as on the work order board.
  task_list_status: {
    open: 'Open',
    completed: 'Completed',
    blocked: 'Blocked',
    all: 'All',
    in_validation: 'In validation',
  },
  task_due_window: {
    today: 'Today',
    overdue: 'Overdue',
    this_week: 'This week',
    /** Spec 0156 D-1. */
    this_month: 'This month',
  },
  task_assignment_scope: {
    assigned_to_me: 'Assigned to me',
    requested_by_me: 'Requested by me',
    assigned_by_me: 'Assigned by me',
    created_by_me: 'Created by me',
    observed_by_me: 'Observed by me',
    all: 'All',
    visible: 'All visible',
  },
  // Spec 0284: outcome of a staff training (grid, filter, detail, form).
  staff_training_outcome: {
    passed: 'Passed',
    failed: 'Failed',
  },
}

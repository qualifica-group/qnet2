<?php

declare(strict_types=1);

namespace App\Authorization;

use App\Enums\WorkOrderType;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\WorkOrders\Chat\WorkOrderChatAccess;
use App\Services\WorkOrders\WorkOrderTypeAccess;
use Illuminate\Database\Eloquent\Model;

/**
 * ResourceAuthorization for the `work-orders` resource (spec 0093).
 *
 * Every field's ceiling is visible+editable when the actor may write
 * (create/update), else visible+readonly — EXCEPT `code`/`quote_id` (D-1/
 * D-5), writable ONLY in create ($model === null); once persisted both are
 * permanently readonly regardless of write ability, mirroring
 * UnitsOfMeasureAuthorization's own `code` ceiling. `status` does not appear
 * (D-3): it is never client-writable.
 *
 * Spec 0096: `start_date` is `required` — a commessa has a start date — but
 * plainly editable after create, deliberately NOT create-only like
 * `code`/`quote_id`. `supervisor_ids` ("Responsabili") is optional (user
 * decision 2026-10-20).
 * `participant_slots` ("Partecipanti") is the optional team, the same
 * `multiselect` field type OpportunitiesAuthorization declares for its own
 * slot field.
 *
 * `attribute_values` (spec 0098): declared EXPLICITLY, same `custom` type and
 * visible/editable-when-may-write ceiling as `attribute_values` on
 * QuotesAuthorization — no contextual exception.
 */
class WorkOrdersAuthorization extends AbstractResourceAuthorization
{
    public function resource(): string
    {
        return 'work-orders';
    }

    /**
     * @return array<int, FieldDefinition>
     */
    public function fields(): array
    {
        return [
            new FieldDefinition('code', 'text'),
            new FieldDefinition('quote_id', 'select'),
            new FieldDefinition('title', 'text'),
            new FieldDefinition('type', 'select', mandatory: true),
            new FieldDefinition('start_date', 'date', mandatory: true),
            new FieldDefinition('supervisor_ids', 'multiselect'),
            new FieldDefinition('participant_slots', 'multiselect'),
            new FieldDefinition('callback_date', 'date'),
            // Spec 0438: the "Data di assegnazione", same ceiling as callback_date.
            new FieldDefinition('assignment_date', 'date'),
            new FieldDefinition('description', 'textarea'),
            new FieldDefinition('is_force_closed', 'select'),
            new FieldDefinition('force_close_reason', 'textarea'),
            new FieldDefinition('quote_line_ids', 'select'),
            new FieldDefinition('attribute_values', 'custom'),
            // Spec 0124, D-5: same create-only ceiling as code/quote_id
            // below — writable only when generating the Commessa, then
            // permanently readonly.
            new FieldDefinition('task_template_id', 'select'),
            // Spec 0322: the "Stato lavorazione", editable after create like any plain field.
            new FieldDefinition('work_order_workflow_status_id', 'select'),
            // Spec 0431: the own references of a commessa born without an offer.
            new FieldDefinition('registry_id', 'select'),
            new FieldDefinition('company_id', 'select'),
            new FieldDefinition('company_site_id', 'select'),
            new FieldDefinition('operational_site_id', 'select'),
            new FieldDefinition('product_lines', 'custom'),
            new FieldDefinition('product_ids', 'multiselect'),
        ];
    }

    /**
     * @return array<int, string>
     */
    public function actions(): array
    {
        return ['delete', 'export', 'import', 'view_activity', 'view_documents', 'view_emails', 'send_email', 'request_update', 'view_costs', 'view_invoices', 'manage_costs', 'view_contract_data', 'manage_payments', 'force_close', 'reopen', 'view_chat', 'write_chat', 'view_page', 'edit_page', 'request_proforma', 'record_progress'];
    }

    /**
     * @return array<string, FieldPermission>
     */
    protected function fieldPermissionCeiling(User $actor, ?Model $model): array
    {
        $mayWrite = $this->actorMayWrite($actor, $model);
        // code/quote_id (D-1/D-5): writable only in create, permanently
        // readonly once a $model exists, regardless of write ability — the
        // immutability itself is enforced ahead of this ceiling by
        // UpdateWorkOrderRequest's own `prohibited` rules.
        $mayWriteOnlyAtCreate = $mayWrite && $model === null;
        // The closure is a detail action of whoever runs the commessa (WorkOrderPolicy::manage).
        $mayClose = $mayWrite || ($model instanceof WorkOrder && $actor->can('manage', $model));
        // Spec 0431: the commessa's own references exist only without an offer; otherwise the offer owns them.
        $references = $mayWrite && ($model === null || ($model instanceof WorkOrder && $model->is_standalone))
            ? FieldPermission::visibleEditable()
            : FieldPermission::visibleReadonly();

        return [
            'code' => $mayWriteOnlyAtCreate ? FieldPermission::visibleEditable() : FieldPermission::visibleReadonly(),
            'quote_id' => $mayWriteOnlyAtCreate ? FieldPermission::visibleEditable(required: true) : FieldPermission::visibleReadonly(required: true),
            'title' => $mayWrite ? FieldPermission::visibleEditable() : FieldPermission::visibleReadonly(),
            'type' => $mayWrite ? FieldPermission::visibleEditable(required: true) : FieldPermission::visibleReadonly(required: true),
            // Spec 0096, D-6: required, but plainly editable after create —
            // no create-only ceiling like code/quote_id.
            'start_date' => $mayWrite ? FieldPermission::visibleEditable(required: true) : FieldPermission::visibleReadonly(required: true),
            'supervisor_ids' => $mayWrite ? FieldPermission::visibleEditable() : FieldPermission::visibleReadonly(),
            'participant_slots' => $mayWrite ? FieldPermission::visibleEditable() : FieldPermission::visibleReadonly(),
            'callback_date' => $mayWrite ? FieldPermission::visibleEditable() : FieldPermission::visibleReadonly(),
            'assignment_date' => $mayWrite ? FieldPermission::visibleEditable() : FieldPermission::visibleReadonly(),
            'description' => $mayWrite ? FieldPermission::visibleEditable() : FieldPermission::visibleReadonly(),
            'is_force_closed' => $mayClose ? FieldPermission::visibleEditable() : FieldPermission::visibleReadonly(),
            'force_close_reason' => $mayClose ? FieldPermission::visibleEditable() : FieldPermission::visibleReadonly(),
            'quote_line_ids' => $mayWrite ? FieldPermission::visibleEditable() : FieldPermission::visibleReadonly(),
            'attribute_values' => $mayWrite ? FieldPermission::visibleEditable() : FieldPermission::visibleReadonly(),
            'task_template_id' => $mayWriteOnlyAtCreate ? FieldPermission::visibleEditable() : FieldPermission::visibleReadonly(),
            'work_order_workflow_status_id' => $mayWrite ? FieldPermission::visibleEditable() : FieldPermission::visibleReadonly(),
            'registry_id' => $references,
            'company_id' => $references,
            'company_site_id' => $references,
            'operational_site_id' => $references,
            'product_lines' => $references,
            'product_ids' => $references,
        ];
    }

    /**
     * In create context a commessa of either type may be written: a project one
     * is created with `project-work-orders.create` (user decision 2026-12-09),
     * and the "Nuova commessa di progetto" form reads this very metadata. The
     * type actually submitted is still authorized by WorkOrderPolicy::create.
     */
    protected function actorMayWrite(User $actor, ?Model $model): bool
    {
        return parent::actorMayWrite($actor, $model)
            || ($model === null && $actor->can(WorkOrderTypeAccess::createPermission(WorkOrderType::Project)));
    }

    /**
     * @return array<string, bool>
     */
    public function actionPermissions(User $actor, ?Model $model): array
    {
        $chat = app(WorkOrderChatAccess::class);

        return [
            // Spec 0243, D-1: not offered once accounting documents hang off it.
            'delete' => $model !== null && $actor->can('work-orders.delete')
                && ! ($model instanceof WorkOrder && $model->hasAccountingDocuments()),
            'export' => $actor->can('work-orders.export'),
            'import' => $actor->can('work-orders.import'),
            // Gates the ActivityLogSection in the detail (spec 0034); the
            // record-level `work-orders.view` boundary is enforced
            // separately by GET /api/activity-log/work-orders/{id}.
            'view_activity' => $model !== null && $actor->can('work-orders.viewActivity'),
            // Spec 0134: gates the DocumentsSection tab in the detail.
            'view_documents' => $model !== null && $actor->can('work-orders.viewDocuments'),
            // Spec 0175, D-14: gates the "Email" tab / "Nuova email" button in
            // the detail. Membership scoping is already satisfied by reaching
            // this response at all (GET .../{workOrder} itself requires
            // WorkOrderPolicy::view, which applies the same isInScope rule).
            'view_emails' => $model !== null && $actor->can('work-orders.viewEmails'),
            'send_email' => $model !== null && $actor->can('work-orders.sendEmail'),
            // Spec 0352, D-2/D-3: permission + perimeter, only while open / in progress.
            'request_update' => $model instanceof WorkOrder && $actor->can('requestUpdate', $model)
                && $model->work_phase->isOngoing(),
            // Spec 0190, D-4: gate the "Costi" section and its editor.
            'view_costs' => $model !== null && $actor->can('work-orders.viewCosts'),
            // Spec 0282, D-8: gates the "Proforma attiva/passiva" tabs.
            'view_invoices' => $model !== null && $actor->can('work-orders.viewInvoices'),
            'manage_costs' => $model !== null && $actor->can('work-orders.manageCosts'),
            // Spec 0201, D-10: gate the "Dati contrattuali" tab and its payment editor;
            // spec 0380: both need the costs too (WorkOrderPolicy::withCosts).
            'view_contract_data' => $model instanceof WorkOrder && $actor->can('viewContractData', $model),
            'manage_payments' => $model instanceof WorkOrder && $actor->can('managePayments', $model),
            // "Chiusura forzata"/"Riapri" are detail actions, not fields (user
            // directive 2026-10-06): the record-level `manage` rule of the
            // PATCH they send, exactly one of the two by the closure state.
            'force_close' => $this->mayToggleForceClose($actor, $model, false),
            'reopen' => $this->mayToggleForceClose($actor, $model, true),
            // Spec 0359: the single chat rule, never a Gate ability; none with CHAT_ENABLED off (spec 0432).
            'view_chat' => $model instanceof WorkOrder && WorkOrderChatAccess::isEnabled() && $chat->canRead($actor, $model),
            'write_chat' => $model instanceof WorkOrder && WorkOrderChatAccess::isEnabled() && $chat->canWrite($actor, $model),
            // Spec 0420, D-2: the notes page follows the very same rule as the chat.
            'view_page' => $model instanceof WorkOrder && $chat->canRead($actor, $model),
            'edit_page' => $model instanceof WorkOrder && $chat->canWrite($actor, $model),
            // Ticket #427857: the grid's "€" action in the detail header. Reaching
            // the detail already proves the record-level `view` the endpoint asks;
            // whether a request may still be raised is the summary's call (spec 0193).
            // Spec 0431 (D-9): a commessa born without an offer has no line to bill.
            'request_proforma' => $model instanceof WorkOrder && ! $model->is_standalone && $actor->can('proforma-requests.create'),
            // "Lista avanzamenti commessa": recording and deleting run the commessa, not its form.
            'record_progress' => $model instanceof WorkOrder && $actor->can('manage', $model),
        ];
    }

    /** Whether $actor may manage $model while its `is_force_closed` equals $whenForceClosed. */
    private function mayToggleForceClose(User $actor, ?Model $model, bool $whenForceClosed): bool
    {
        return $model instanceof WorkOrder
            && (bool) $model->is_force_closed === $whenForceClosed
            && $actor->can('manage', $model);
    }
}

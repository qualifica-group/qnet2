<?php

namespace App\Policies;

use App\Enums\TeamActivityRecordEnum;
use App\Enums\WorkOrderType;
use App\Models\User;
use App\Models\WorkOrder;
use App\Policies\Abstracts\BasePolicy;
use App\Services\WorkOrders\WorkOrderTypeAccess;
use App\Services\WorkOrders\WorkOrderVisibilityScope;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

/**
 * CRUD policy for the `work-orders` resource (spec 0093), plus the
 * membership scoping of the user directive 2026-09-02: a Commessa is
 * readable and writable only by its own Responsabili/Partecipanti, unless
 * the actor holds `work-orders.viewAll` (or is super-admin).
 *
 * `update`/`delete` are scoped by the SAME rule as `view` on purpose: a
 * record an actor may not see is not a record they may edit or delete by
 * guessing its id.
 *
 * `manage` (user directive 2026-11-23) is what the people running the
 * commessa do outside its form: force close/reopen, the task board and its
 * "Fasi". Whoever may `update`, or a Responsabile/Partecipante who may
 * `view` it; the form itself stays `update`. Not a permission: absent from
 * abilities() on purpose.
 *
 * `viewActivity` stays resource-level (BasePolicy): the aggregated log's
 * per-record boundary is `view`, which PolicyActivityLogAuthorizer already
 * checks on the record itself.
 *
 * Two modules (user decision 2026-11-25, WorkOrderTypeAccess): a `project`
 * commessa is opened with `project-work-orders.view` instead of
 * `work-orders.view`, and before() keeps it out of reach of every ability
 * for whoever lacks that permission. Creating one asks for
 * `project-work-orders.create`, and its membership scope ignores the
 * Commesse tiers (WorkOrderVisibilityScope, user decision 2026-12-09). The
 * other abilities keep their `work-orders.*` permission whatever the type.
 */
class WorkOrderPolicy extends BasePolicy
{
    protected function resource(): string
    {
        return 'work-orders';
    }

    /**
     * Runs after the super-admin bypass (Gate::before): a project commessa the
     * actor may not see is denied for every record ability. Resource-level
     * abilities (no record) and processing commesse fall through.
     */
    public function before(User $user, string $ability, mixed ...$arguments): ?bool
    {
        $record = $arguments[0] ?? null;

        return $record instanceof WorkOrder && WorkOrderTypeAccess::isHiddenFrom($user, $record) ? false : null;
    }

    public function view(User $user, Model $model): bool|Response
    {
        $permission = $model instanceof WorkOrder ? WorkOrderTypeAccess::viewPermission($model->type) : $this->permission('view');

        return $this->withinPerimeter($user->can($permission), fn (): bool => $this->isInScope($user, $model), 'work_order_out_of_scope');
    }

    /**
     * A project commessa is created with `project-work-orders.create` (user
     * decision 2026-12-09), a processing one, the default, with `work-orders.create`.
     */
    public function create(User $user, ?WorkOrderType $type = null): bool|Response
    {
        return $user->can(WorkOrderTypeAccess::createPermission($type));
    }

    public function update(User $user, Model $model): bool|Response
    {
        return $this->withinPerimeter($user->can($this->permission('update')), fn (): bool => $this->isInScope($user, $model), 'work_order_out_of_scope');
    }

    public function manage(User $user, WorkOrder $workOrder): bool
    {
        return $user->can('update', $workOrder)
            || ($user->can('view', $workOrder) && WorkOrderVisibilityScope::isMember($workOrder, $user));
    }

    public function delete(User $user, Model $model): bool|Response
    {
        return $this->withinPerimeter($user->can($this->permission('delete')), fn (): bool => $this->isInScope($user, $model), 'work_order_out_of_scope');
    }

    /**
     * Resource-level gate lifting the membership scoping: with this ability
     * the actor sees every commessa, not only the ones they are Responsabile
     * or Partecipante of.
     */
    public function viewAll(User $user): bool
    {
        return $user->can($this->permission('viewAll'));
    }

    /**
     * Resource-level middle tier (spec 0316): adds the commesse whose source
     * offer sits in one of the actor's operational sites.
     */
    public function viewSite(User $user): bool
    {
        return $user->can($this->permission('viewSite'));
    }

    /**
     * Resource-level (spec 0340): adds the commesse whose source offers carry
     * a revenue category in the actor's competence.
     */
    public function viewCompetence(User $user): bool
    {
        return $user->can($this->permission('viewCompetence'));
    }

    /**
     * Resource-level (spec 0446): adds the commesse where a Responsabile or
     * Partecipante is one of the actor's sottoposti in the org chart.
     */
    public function viewTeam(User $user): bool
    {
        return $user->can($this->permission('viewTeam'));
    }

    /**
     * Resource-level, exactly like OpportunityPolicy::viewDocuments (spec
     * 0134): it gates the documents tab of the detail, NOT the single
     * attachment, which AttachmentPolicy keeps authorizing on its own.
     */
    public function viewDocuments(User $user): bool
    {
        return $user->can($this->permission('viewDocuments'));
    }

    /**
     * Gates the "Email" tab and its history (spec 0175, D-14): unlike
     * viewDocuments above, this one DOES take the record — D-3 requires the
     * same membership scoping as view/update/delete, not just the resource
     * permission, since the tab surfaces other actors' sent/queued/failed
     * emails.
     */
    public function viewEmails(User $user, WorkOrder $workOrder): Response
    {
        return $this->withinPerimeter($user->can($this->permission('viewEmails')), fn (): bool => $this->isInScope($user, $workOrder), 'work_order_out_of_scope');
    }

    /**
     * Gates drafting/editing/sending an email from this commessa (spec 0175,
     * D-14): same permission + membership-scoping shape as viewEmails above.
     * Ownership of a single draft (D-3: only its own author may edit/delete
     * it) is a separate, per-record check the email endpoints enforce on the
     * OutboundEmail itself, not here.
     */
    public function sendEmail(User $user, WorkOrder $workOrder): Response
    {
        return $this->withinPerimeter($user->can($this->permission('sendEmail')), fn (): bool => $this->isInScope($user, $workOrder), 'work_order_out_of_scope');
    }

    /**
     * "Richiedi aggiornamento" (spec 0352, D-2): permission plus the same
     * membership scoping as the other record actions.
     */
    public function requestUpdate(User $user, WorkOrder $workOrder): Response
    {
        return $this->withinPerimeter($user->can($this->permission('requestUpdate')), fn (): bool => $this->isInScope($user, $workOrder), 'work_order_out_of_scope');
    }

    /**
     * Gates the "Costi" section and the budget/actual comparison (spec 0190,
     * D-4): permission plus the same membership scoping as view.
     */
    public function viewCosts(User $user, WorkOrder $workOrder): Response
    {
        return $this->withinPerimeter($user->can($this->permission('viewCosts')), fn (): bool => $this->isInScope($user, $workOrder), 'work_order_out_of_scope');
    }

    /**
     * Gates the "Proforma attiva"/"Proforma passiva" tabs (spec 0282, D-3):
     * permission plus the same membership scoping as view, and deliberately
     * independent of invoices.viewAny / purchase-invoices.viewAny.
     */
    public function viewInvoices(User $user, WorkOrder $workOrder): Response
    {
        return $this->withinPerimeter($user->can($this->permission('viewInvoices')), fn (): bool => $this->isInScope($user, $workOrder), 'work_order_out_of_scope');
    }

    /**
     * Gates entering/editing/deleting the commessa's actual costs (spec 0190,
     * D-4/D-7): deliberately independent of the commessa's open/closed state.
     */
    public function manageCosts(User $user, WorkOrder $workOrder): Response
    {
        return $this->withinPerimeter($user->can($this->permission('manageCosts')), fn (): bool => $this->isInScope($user, $workOrder), 'work_order_out_of_scope');
    }

    /**
     * Gates the "Dati contrattuali" tab and its figures (spec 0201, D-10):
     * permission plus the same membership scoping as view. Spec 0380: whoever
     * does not see the costs does not see the contract data at all.
     */
    public function viewContractData(User $user, WorkOrder $workOrder): Response
    {
        return $this->withinPerimeter($this->withCosts($user, 'viewContractData'), fn (): bool => $this->isInScope($user, $workOrder), 'work_order_out_of_scope');
    }

    /**
     * Gates editing a line's payment status/agreement/unpaid flag (spec 0201,
     * D-10/D-12): independent of the commessa's open/closed state. Spec 0380:
     * the editor lives in the contract data, so it needs the costs too.
     */
    public function managePayments(User $user, WorkOrder $workOrder): Response
    {
        return $this->withinPerimeter($this->withCosts($user, 'managePayments'), fn (): bool => $this->isInScope($user, $workOrder), 'work_order_out_of_scope');
    }

    /** Spec 0380: $ability held together with viewCosts. */
    private function withCosts(User $user, string $ability): bool
    {
        return $user->can($this->permission($ability)) && $user->can($this->permission('viewCosts'));
    }

    /**
     * @return array<int, string>
     */
    public static function abilities(): array
    {
        return [...parent::abilities(), 'viewAll', 'viewSite', 'viewCompetence', 'viewTeam', 'viewDocuments', 'viewEmails', 'sendEmail', 'requestUpdate', 'viewCosts', 'viewInvoices', 'manageCosts', 'viewContractData', 'managePayments', TeamActivityRecordEnum::ABILITY];
    }

    private function isInScope(User $user, Model $model): bool
    {
        return ! $model instanceof WorkOrder || WorkOrderVisibilityScope::isVisibleTo($user, $model);
    }
}

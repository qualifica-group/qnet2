<?php

namespace App\Policies;

use App\Models\Opportunity;
use App\Models\User;
use App\Policies\Abstracts\BasePolicy;
use App\Services\Opportunities\OpportunityVisibilityScope;
use App\Support\Notifications\AssignmentNotificationChannels;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

/**
 * Standard CRUD policy for the `opportunities` resource (spec 0040),
 * auto-discovered by Laravel from the Opportunity model. One addition beyond
 * BasePolicy: `viewDocuments` gates the opportunity documents section (the
 * reused polymorphic Attachment subsystem), mirroring how BasePolicy's own
 * `viewActivity` gates the activity-log section.
 */
class OpportunityPolicy extends BasePolicy
{
    protected function resource(): string
    {
        return 'opportunities';
    }

    /**
     * Resource-level gate for the documents section on the opportunity
     * detail; the per-attachment boundary is enforced separately by
     * AttachmentPolicy on each attachment endpoint.
     */
    public function viewDocuments(User $user): bool
    {
        return $user->can($this->permission('viewDocuments'));
    }

    /**
     * Spec 0316, D-8: record-level abilities need the resource permission AND
     * the record to be visible to the actor (viewAll, supervisor, manager or, spec 0340, competence).
     */
    public function view(User $user, Model $model): bool|Response
    {
        return $this->withinPerimeter($user->can($this->permission('view')), fn (): bool => $this->isVisible($user, $model), 'opportunity_out_of_scope');
    }

    /**
     * Resource-level gate lifting the record scoping (see
     * OpportunityVisibilityScope).
     */
    public function viewAll(User $user): bool
    {
        return $user->can($this->permission('viewAll'));
    }

    /**
     * Resource-level gate for the competence visibility level (spec 0340): the
     * actor also sees the opportunities in their assignment competence. A ROW
     * gate, it grants no action (D-5).
     */
    public function viewCompetence(User $user): bool
    {
        return $user->can($this->permission('viewCompetence'));
    }

    /**
     * Resource-level gate for the team visibility level (spec 0446): the actor
     * also sees the opportunities of their sottoposti in the org chart. A ROW
     * gate, it grants no action.
     */
    public function viewTeam(User $user): bool
    {
        return $user->can($this->permission('viewTeam'));
    }

    public function update(User $user, Model $model): bool|Response
    {
        return $this->withinPerimeter($user->can($this->permission('update')), fn (): bool => $this->isVisible($user, $model), 'opportunity_out_of_scope');
    }

    public function delete(User $user, Model $model): bool|Response
    {
        return $this->withinPerimeter($user->can($this->permission('delete')), fn (): bool => $this->isVisible($user, $model), 'opportunity_out_of_scope');
    }

    private function isVisible(User $user, Model $model): bool
    {
        return ! $model instanceof Opportunity || OpportunityVisibilityScope::isVisibleTo($user, $model);
    }

    /**
     * @return array<int, string>
     */
    public static function abilities(): array
    {
        return [...parent::abilities(), 'viewAll', 'viewCompetence', 'viewTeam', 'viewDocuments', AssignmentNotificationChannels::BELL_ABILITY, AssignmentNotificationChannels::MAIL_ABILITY];
    }
}

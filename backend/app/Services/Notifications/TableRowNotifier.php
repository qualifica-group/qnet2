<?php

declare(strict_types=1);

namespace App\Services\Notifications;

use App\CustomFields\Table\TableRowTrigger;
use App\Enums\AssignmentTargetEnum;
use App\Models\CustomFieldDefinition;
use App\Models\EmailTemplate;
use App\Models\Opportunity;
use App\Models\Quote;
use App\Models\Registry;
use App\Models\User;
use App\Models\WorkOrder;
use App\Notifications\InspectionCustomerCheckNotification;
use App\Notifications\TableRowNotification;
use App\RequestManagement\ApplicableAttribute;
use App\Services\WorkOrders\WorkOrderReferences;
use App\Support\Notifications\NotifyRecipients;
use App\Support\Notifications\RecordDetails;
use App\Support\Notifications\SiteResponsibles;
use App\Support\Notifications\TableRowDetails;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Turns "a row of a flexible table field fired its event" into notifications
 * (spec 0390). Called explicitly by every writer of flexible values (no model
 * observers, constraint since spec 0077): the work order and quote attribute
 * writers, ProductService and CustomFieldWriter, each passing the map before
 * and after its write.
 *
 * Silent for system writes (D-5): under AssignmentNotifier::muted() (legacy
 * migration, realign, imports) or with nobody authenticated (jobs, console).
 * Notifications leave only once the write is durable, the author excluded.
 *
 * The ISO inspections field of a work order also tells the Responsabile
 * amministrativo of its site to check the customer (spec 0463 D-6,
 * `work-orders.inspection_customer_check`).
 */
final class TableRowNotifier
{
    public function __construct(private readonly TableRowEmailRenderer $renderer) {}

    /**
     * @param  Collection<int, ApplicableAttribute>  $attributes  the set the write was validated against
     * @param  array<string, mixed>  $before  `attribute_values` before the write
     * @param  array<string, mixed>  $after  `attribute_values` after the write
     */
    public function notifyAttributes(Model $record, Collection $attributes, array $before, array $after): void
    {
        $fields = $attributes
            ->filter(fn (ApplicableAttribute $attribute): bool => $attribute->type === 'table')
            ->map(fn (ApplicableAttribute $attribute): array => ['key' => $attribute->code, 'name' => $attribute->name, 'config' => $attribute->config]);

        $this->notify($record, $fields, $before, $after);
    }

    /**
     * @param  Collection<string, CustomFieldDefinition>  $definitions
     * @param  array<string, mixed>  $before  the stored custom field values before the write
     * @param  array<string, mixed>  $after  the stored custom field values after the write
     */
    public function notifyCustomFields(Model $record, Collection $definitions, array $before, array $after): void
    {
        $fields = $definitions
            ->filter(fn (CustomFieldDefinition $definition): bool => $definition->type === 'table')
            ->map(fn (CustomFieldDefinition $definition): array => ['key' => $definition->key, 'name' => (string) $definition->label, 'config' => $definition->config ?? []]);

        $this->notify($record, $fields, $before, $after);
    }

    /**
     * @param  Collection<array-key, array{key: string, name: string, config: array<string, mixed>}>  $fields
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    private function notify(Model $record, Collection $fields, array $before, array $after): void
    {
        // Step 1: bulk writes and writes with nobody behind them stay silent (D-5)
        $actor = Auth::user();

        if (AssignmentNotifier::isMuted() || ! $actor instanceof User) {
            return;
        }

        // Step 2: the rows that fired, per field
        $events = [];

        foreach ($fields as $field) {
            foreach (TableRowTrigger::firedRows($field['config'], $before[$field['key']] ?? null, $after[$field['key']] ?? null) as $row) {
                $events[] = ['field' => $field, 'row' => $row];
            }
        }

        if ($events === []) {
            return;
        }

        // Step 3: dispatch once the write is durable; the record exists by then
        DB::afterCommit(function () use ($record, $actor, $events): void {
            foreach ($events as $event) {
                $this->dispatch($record, $actor, $event['field'], $event['row']);
                $this->dispatchCustomerCheck($record, $actor, $event['field']['key']);
            }
        });
    }

    /**
     * @param  array{key: string, name: string, config: array<string, mixed>}  $field
     * @param  array<string, mixed>  $row
     */
    private function dispatch(Model $record, User $actor, array $field, array $row): void
    {
        $notify = $field['config']['notify'];
        $users = NotifyRecipients::users($record, $notify, $actor);
        $emails = NotifyRecipients::freeAddresses($notify, $users, $actor);

        if ($users->isEmpty() && $emails === []) {
            return;
        }

        $template = is_int($notify['email_template_id'] ?? null) ? EmailTemplate::query()->find($notify['email_template_id']) : null;
        $trigger = is_string($notify['trigger'] ?? null) ? $notify['trigger'] : null;
        $label = RecordDetails::labelFor($record);

        $notification = new TableRowNotification(
            fieldName: $field['name'],
            triggerLabel: $trigger === null ? null : TableRowDetails::columnLabel($field['config'], $trigger),
            recordLabel: trim($label) === '' ? '#'.$record->getKey() : $label,
            target: $this->target($record),
            recordId: (int) $record->getKey(),
            actorName: $actor->name,
            email: $template === null ? null : $this->renderer->render($template, $record, $actor),
            rowDetails: TableRowDetails::for($field['config'], $row),
            recordDetails: RecordDetails::for($record),
        );

        Notification::send($users, $notification);

        foreach ($emails as $email) {
            Notification::route('mail', $email)->notify($notification);
        }
    }

    /**
     * The legacy VerificaPagamentoIso (spec 0463 D-6). Nothing for another
     * field or record, or when the site has no such responsible (or only the
     * author, or an inactive user).
     */
    private function dispatchCustomerCheck(Model $record, User $actor, string $fieldKey): void
    {
        $check = config('work-orders.inspection_customer_check');

        if (! $record instanceof WorkOrder || $fieldKey !== $check['field']) {
            return;
        }

        $users = User::query()
            ->whereKey(SiteResponsibles::userIds($record, [$check['site_responsible']]))
            ->whereKeyNot($actor->id)
            ->where('is_active', true)
            ->get();

        if ($users->isEmpty()) {
            return;
        }

        Notification::send($users, new InspectionCustomerCheckNotification(
            workOrderId: (int) $record->id,
            workOrderCode: (string) $record->code,
            workOrderTitle: (string) $record->title,
            customerName: app(WorkOrderReferences::class)->registry($record)?->name,
            details: RecordDetails::for($record),
        ));
    }

    private function target(Model $record): ?AssignmentTargetEnum
    {
        return match (true) {
            $record instanceof Registry => AssignmentTargetEnum::Registry,
            $record instanceof Opportunity => AssignmentTargetEnum::Opportunity,
            $record instanceof Quote => AssignmentTargetEnum::Quote,
            $record instanceof WorkOrder => AssignmentTargetEnum::WorkOrder,
            default => null,
        };
    }
}

<?php

declare(strict_types=1);

namespace App\Notifications;

use App\DataObjects\Notifications\NotificationData;
use App\Enums\NotificationLevelEnum;
use App\Enums\TeamActivityRecordEnum;
use App\Models\User;
use App\Notifications\Concerns\QueuesMailSeparately;
use App\Notifications\Concerns\RespectsEmailPreference;
use App\Support\Notifications\RecordMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * "ISO payment check" (spec 0463 D-6), the legacy VerificaPagamentoIso: sent
 * to the Responsabile amministrativo of the work order's site when an ISO
 * inspection alert fires, to check the customer. The legacy text in the
 * qnet-2 email: greeting, work order card and button. Bell always, mail per
 * preference, the link only for a recipient who may open the work order.
 */
class InspectionCustomerCheckNotification extends Notification implements ShouldQueue
{
    use Queueable, QueuesMailSeparately, RespectsEmailPreference;

    /**
     * @param  array<string, string>  $details  the work order's detail card
     */
    public function __construct(
        private readonly int $workOrderId,
        private readonly string $workOrderCode,
        private readonly string $workOrderTitle,
        private readonly ?string $customerName,
        private readonly array $details = [],
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return $this->databaseAndPreferredMail($notifiable);
    }

    /**
     * @return array{title: string|null, message: string|null, level: string, action_url: string|null}
     */
    public function toArray(object $notifiable): array
    {
        return (new NotificationData(
            title: $this->title(),
            message: implode(' ', $this->lines()),
            level: NotificationLevelEnum::Info,
            actionUrl: $this->pathFor($notifiable),
        ))->toArray();
    }

    public function toMail(object $notifiable): MailMessage
    {
        return RecordMail::compose(
            (new MailMessage)
                ->subject($this->title())
                ->greeting(__('Hello :name,', ['name' => $notifiable->name])),
            $this->lines(),
            $this->details,
            $this->pathFor($notifiable),
        );
    }

    private function pathFor(object $notifiable): ?string
    {
        /** @var User $notifiable */
        return TeamActivityRecordEnum::WorkOrder->pathFor($notifiable, $this->workOrderId);
    }

    private function title(): string
    {
        return __('ISO payment check');
    }

    /**
     * The legacy lines: the check on the customer, the work order's number and its title.
     *
     * @return array<int, string>
     */
    private function lines(): array
    {
        return array_values(array_filter([
            __('A check on the customer is needed: :name', ['name' => (string) $this->customerName]),
            __('For the work order in progress no. :code', ['code' => $this->workOrderCode]),
            $this->workOrderTitle,
        ], fn (string $line): bool => trim($line) !== ''));
    }
}

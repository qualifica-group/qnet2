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
 * "New contract to validate" (spec 0463 D-1), the legacy
 * ResponsibleValidationContract: sent to the contract validation managers of
 * the offer's site when its contract is born. The legacy text (D-7) in the
 * qnet-2 email: greeting, offer card and button. Bell always, mail per
 * preference; only a recipient who may open the contract is notified (D-8).
 */
class ContractToValidateNotification extends Notification implements ShouldQueue
{
    use Queueable, QueuesMailSeparately, RespectsEmailPreference;

    /**
     * @param  array<string, string>  $details  the offer's detail card
     */
    public function __construct(
        private readonly int $contractId,
        private readonly string $quoteLabel,
        private readonly ?string $customerName,
        private readonly string $actorName,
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
        return TeamActivityRecordEnum::Contract->pathFor($notifiable, $this->contractId);
    }

    private function title(): string
    {
        return __('New contract to validate');
    }

    /**
     * The legacy lines: the request, the offer's title, its customer and who won it.
     *
     * @return array<int, string>
     */
    private function lines(): array
    {
        return array_values(array_filter([
            __('You have a new contract to validate.'),
            $this->quoteLabel,
            $this->customerName === null ? null : __('Customer: :name', ['name' => $this->customerName]),
            __('Offer validated by: :name', ['name' => $this->actorName]),
        ], fn (?string $line): bool => $line !== null && trim($line) !== ''));
    }
}

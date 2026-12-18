<?php

declare(strict_types=1);

namespace App\Notifications;

use App\DataObjects\Notifications\NotificationData;
use App\Enums\ExportStatus;
use App\Enums\NotificationLevelEnum;
use App\Notifications\Concerns\QueuesMailSeparately;
use App\Notifications\Concerns\RespectsEmailPreference;
use App\Support\Notifications\RecordMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * An export generated in background has ended (spec 0465, D-3): ready or failed. Bell always, email by the user's
 * preference; both lead to "I miei export", where the file is downloaded (a notification can only navigate).
 */
class ExportFinishedNotification extends Notification implements ShouldQueue
{
    use Queueable, QueuesMailSeparately, RespectsEmailPreference;

    /** The page that lists the user's exports. */
    private const string PATH = '/exports';

    public function __construct(
        private readonly string $label,
        private readonly ExportStatus $status,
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
            message: $this->line(),
            level: $this->completed() ? NotificationLevelEnum::Success : NotificationLevelEnum::Warning,
            actionUrl: self::PATH,
        ))->toArray();
    }

    public function toMail(object $notifiable): MailMessage
    {
        return RecordMail::compose(
            (new MailMessage)
                ->subject($this->title())
                ->greeting(__('Hello :name,', ['name' => $notifiable->name])),
            [$this->line()],
            [],
            self::PATH,
        );
    }

    private function completed(): bool
    {
        return $this->status === ExportStatus::Completed;
    }

    private function title(): string
    {
        return __($this->completed() ? 'exports.notifications.completed_title' : 'exports.notifications.failed_title');
    }

    private function line(): string
    {
        return __($this->completed() ? 'exports.notifications.completed_line' : 'exports.notifications.failed_line', ['label' => $this->label]);
    }
}

<?php

declare(strict_types=1);

namespace App\Services\DocumentiOk;

use App\Models\DocumentiOkSetting;
use Illuminate\Http\Client\ConnectionException;

/**
 * Read/save the single DocumentiOk connection and probe it (spec 0403, D-2).
 */
class DocumentiOkSettingsService
{
    public function __construct(private readonly DocumentiOkClient $client) {}

    /**
     * The saved row, or an empty unsaved instance when nothing is configured.
     */
    public function current(): DocumentiOkSetting
    {
        return DocumentiOkSetting::current() ?? new DocumentiOkSetting;
    }

    /**
     * Creates or updates the only row; a null token keeps the saved one. The webhook
     * secret changes only when `$changeWebhookSecret` is set: a null value then removes it.
     */
    public function save(string $baseUrl, ?string $token, bool $changeWebhookSecret = false, ?string $webhookSecret = null): DocumentiOkSetting
    {
        $setting = $this->current();
        $setting->base_url = $baseUrl;

        if ($token !== null) {
            $setting->token = $token;
        }

        if ($changeWebhookSecret) {
            $setting->webhook_secret = filled($webhookSecret) ? $webhookSecret : null;
        }

        $setting->save();

        return $setting;
    }

    /**
     * Calls GET /me. Returns null when the connection is not configured. The
     * message never carries the token nor the remote body.
     *
     * @return array{ok: bool, http_status: int|null, message: string}|null
     */
    public function test(): ?array
    {
        $setting = DocumentiOkSetting::current();

        if ($setting === null || ! $setting->isConfigured()) {
            return null;
        }

        try {
            $status = $this->client->me($setting)->status();
        } catch (ConnectionException) {
            return ['ok' => false, 'http_status' => null, 'message' => __('documenti_ok.network_error')];
        }

        if ($status === 200) {
            return ['ok' => true, 'http_status' => $status, 'message' => __('documenti_ok.connection_ok')];
        }

        return [
            'ok' => false,
            'http_status' => $status,
            'message' => __('documenti_ok.connection_failed', ['status' => $status]),
        ];
    }
}

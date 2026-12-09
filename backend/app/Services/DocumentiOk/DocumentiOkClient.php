<?php

declare(strict_types=1);

namespace App\Services\DocumentiOk;

use App\Models\DocumentiOkSetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Thin HTTP client for the DocumentiOk public API (spec 0403).
 *
 * No internal retry (the job owns attempts and backoff) and no throw on 4xx/5xx:
 * the caller interprets the Response. A ConnectionException propagates. The token
 * lives only in the Authorization header; this class never logs request or response.
 */
class DocumentiOkClient
{
    /** refresh-rules scope that brings names, groups, file counts and added or removed items too (spec 0450). */
    private const string REFRESH_SCOPE_FULL = 'full';

    /**
     * @param  array<string, mixed>  $payload
     *
     * @throws ConnectionException
     */
    public function upsertChecklist(DocumentiOkSetting $setting, string $externalId, array $payload): Response
    {
        return $this->request($setting)->put($this->checklistPath($externalId), $payload);
    }

    /**
     * @throws ConnectionException
     */
    public function deleteChecklist(DocumentiOkSetting $setting, string $externalId): Response
    {
        return $this->request($setting)->delete($this->checklistPath($externalId));
    }

    /**
     * @param  array<string, mixed>  $payload
     *
     * @throws ConnectionException
     */
    public function upsertCategory(DocumentiOkSetting $setting, string $externalId, array $payload): Response
    {
        return $this->request($setting)->put($this->categoryPath($externalId), $payload);
    }

    /**
     * @throws ConnectionException
     */
    public function deleteCategory(DocumentiOkSetting $setting, string $externalId): Response
    {
        return $this->request($setting)->delete($this->categoryPath($externalId));
    }

    /**
     * Creates or edits a document request (spec 0428): the same idempotent PUT.
     *
     * @param  array<string, mixed>  $payload
     *
     * @throws ConnectionException
     */
    public function upsertRequest(DocumentiOkSetting $setting, string $externalId, array $payload): Response
    {
        return $this->request($setting)->put($this->requestPath($externalId), $payload);
    }

    /**
     * @throws ConnectionException
     */
    public function remindRequest(DocumentiOkSetting $setting, string $externalId): Response
    {
        return $this->request($setting)->post($this->requestPath($externalId).'/remind');
    }

    /**
     * @throws ConnectionException
     */
    public function cancelRequest(DocumentiOkSetting $setting, string $externalId): Response
    {
        return $this->request($setting)->post($this->requestPath($externalId).'/cancel');
    }

    /**
     * @throws ConnectionException
     */
    public function getRequest(DocumentiOkSetting $setting, string $externalId): Response
    {
        return $this->request($setting)->get($this->requestPath($externalId));
    }

    /**
     * Manual approval or rejection of an item (spec 0429, D-2). The note and the
     * reviewer name travel only in the body.
     *
     * @throws ConnectionException
     */
    public function reviewItem(DocumentiOkSetting $setting, string $externalId, int $itemId, string $decision, ?string $note, string $reviewerName): Response
    {
        return $this->request($setting)->post(
            $this->requestPath($externalId).'/items/'.$itemId.'/'.$decision,
            ['note' => $note, 'reviewer_name' => $reviewerName],
        );
    }

    /**
     * @throws ConnectionException
     */
    public function completeRequest(DocumentiOkSetting $setting, string $externalId): Response
    {
        return $this->request($setting)->post($this->requestPath($externalId).'/complete');
    }

    /**
     * Brings the whole current checklist into an open request (spec 0432, full scope by spec 0450);
     * DocumentiOk ignores the scope and refreshes only the rules until it releases the full refresh.
     *
     * @throws ConnectionException
     */
    public function refreshRequestRules(DocumentiOkSetting $setting, string $externalId): Response
    {
        return $this->request($setting)->post($this->requestPath($externalId).'/refresh-rules', ['scope' => self::REFRESH_SCOPE_FULL]);
    }

    /**
     * Queues the AI validation of the current files of an item again (spec 0432): answers 202.
     *
     * @throws ConnectionException
     */
    public function revalidateItem(DocumentiOkSetting $setting, string $externalId, int $itemId): Response
    {
        return $this->request($setting)->post($this->requestPath($externalId).'/items/'.$itemId.'/revalidate');
    }

    /**
     * Moves the files waiting for the AI to manual review (spec 0432). The name travels only in the body.
     *
     * @throws ConnectionException
     */
    public function stopItemValidation(DocumentiOkSetting $setting, string $externalId, int $itemId, string $reviewerName): Response
    {
        return $this->request($setting)->post(
            $this->requestPath($externalId).'/items/'.$itemId.'/stop-validation',
            ['reviewer_name' => $reviewerName],
        );
    }

    /**
     * Asks for the temporary URL of an uploaded file (spec 0429, D-1).
     *
     * @throws ConnectionException
     */
    public function documentDownloadUrl(DocumentiOkSetting $setting, string $externalId, int $documentId): Response
    {
        return $this->request($setting)->get($this->requestPath($externalId).'/documents/'.$documentId.'/download');
    }

    /**
     * @throws ConnectionException
     */
    public function me(DocumentiOkSetting $setting): Response
    {
        return $this->request($setting)->get('/me');
    }

    private function request(DocumentiOkSetting $setting): PendingRequest
    {
        return Http::baseUrl(rtrim((string) $setting->base_url, '/'))
            ->withToken((string) $setting->token)
            ->acceptJson()
            ->asJson()
            ->timeout((int) config('documenti-ok.timeout'))
            ->connectTimeout((int) config('documenti-ok.connect_timeout'));
    }

    private function checklistPath(string $externalId): string
    {
        return '/checklists/'.rawurlencode($externalId);
    }

    private function requestPath(string $externalId): string
    {
        return '/requests/'.rawurlencode($externalId);
    }

    private function categoryPath(string $externalId): string
    {
        return '/categories/'.rawurlencode($externalId);
    }
}

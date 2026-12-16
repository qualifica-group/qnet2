<?php

declare(strict_types=1);

namespace App\Migrations\Support;

use App\DataObjects\CompanySites\BankInput;
use App\DataObjects\CompanySites\CreateBank;
use App\Models\Attachment;
use App\Models\CompanySite;
use App\Services\Attachments\LegacyAttachmentFetcher;
use App\Services\LogoService;
use Illuminate\Http\UploadedFile;
use Throwable;

/**
 * The banks and the logo of a legacy "Società / sedi" record (spec 0462). The
 * logo is downloaded once through the same SSRF boundary as the legacy
 * documents (LegacyAttachmentFetcher) and stored as the site's own file, so it
 * no longer depends on the legacy.
 */
final class LegacyCompanySiteAssets
{
    private const array LOGO_MIME_TYPES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    private const int BANK_NAME_MAX = 191;

    private const int IBAN_MAX = 50;

    public function __construct(
        private readonly LegacyAttachmentFetcher $fetcher,
        private readonly LogoService $logos,
    ) {}

    /**
     * @param  array<string, mixed>  $record
     * @return list<BankInput>
     */
    public function banks(array $record): array
    {
        $banks = [];

        foreach ((array) ($record['banks'] ?? []) as $bank) {
            $name = trim((string) ($bank['name'] ?? ''));

            if ($name === '') {
                continue;
            }

            $banks[] = new BankInput(null, new CreateBank(
                name: mb_substr($name, 0, self::BANK_NAME_MAX),
                iban: isset($bank['iban']) ? mb_substr((string) $bank['iban'], 0, self::IBAN_MAX) : null,
                notes: $bank['notes'] ?? null,
                isPrimary: (bool) ($bank['is_primary'] ?? false),
            ));
        }

        return $banks;
    }

    /**
     * Store the legacy logo on a site that has none. False when there is nothing to store.
     *
     * @param  array<string, mixed>  $record
     * @param  list<string>  $warnings
     */
    public function importLogo(CompanySite $site, array $record, array &$warnings): bool
    {
        $logo = $record['logo'] ?? null;

        if (! is_array($logo) || $site->logo()->exists()) {
            return false;
        }

        $mimeType = strtolower((string) ($logo['mime_type'] ?? ''));

        if (! in_array($mimeType, self::LOGO_MIME_TYPES, true)) {
            $warnings[] = "logo: type {$mimeType} is not an image; not imported.";

            return false;
        }

        try {
            $this->storeLogo($site, $logo, $mimeType);
        } catch (Throwable $exception) {
            $warnings[] = 'logo: not downloaded from the legacy ('.$exception->getMessage().').';

            return false;
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $logo
     */
    private function storeLogo(CompanySite $site, array $logo, string $mimeType): void
    {
        $source = (new Attachment)->forceFill(['external_url' => (string) ($logo['url'] ?? '')]);
        $bytes = $this->fetcher->contents($source, (int) config('attachments.max_size') * 1024);
        $path = tempnam(sys_get_temp_dir(), 'site-logo');

        try {
            file_put_contents($path, $bytes);
            $name = basename((string) ($logo['original_name'] ?? 'logo'));
            $this->logos->set($site, new UploadedFile($path, $name, $mimeType, null, true));
        } finally {
            @unlink($path);
        }
    }
}

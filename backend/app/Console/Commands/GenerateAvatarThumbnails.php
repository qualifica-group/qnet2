<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Attachment;
use App\Models\User;
use App\Services\AvatarThumbnail;
use Illuminate\Console\Command;

/**
 * Aligns the avatars uploaded before the thumbnails existed (production
 * 2026-12-18): every avatar without a thumbnail gets one, so the lists stop
 * embedding the original photos. Idempotent: an avatar that already has its
 * thumbnail is skipped unless `--force`. The original files are never touched.
 */
class GenerateAvatarThumbnails extends Command
{
    protected $signature = 'avatars:thumbnails {--force : Regenerate the thumbnails that already exist}';

    protected $description = 'Generate the small copy of the user avatars the lists embed';

    public function handle(AvatarThumbnail $thumbnails): int
    {
        $force = (bool) $this->option('force');
        $generated = 0;
        $skipped = 0;
        $failed = 0;

        // Step 1: every user avatar, one row at a time (the originals can weigh MBs).
        $avatars = Attachment::query()
            ->where('attachable_type', (new User)->getMorphClass())
            ->where('collection', User::AVATAR_COLLECTION);

        foreach ($avatars->lazyById() as $avatar) {
            /** @var Attachment $avatar */
            if (! $force && isset($avatar->metadata[AvatarThumbnail::METADATA_KEY])) {
                $skipped++;

                continue;
            }

            // Step 2: the thumbnail, or a report when the file cannot give one.
            if ($thumbnails->store($avatar)) {
                $generated++;

                continue;
            }

            $failed++;
            $this->warn("  no thumbnail: avatar #{$avatar->id} of user {$avatar->attachable_id} ({$avatar->path}): file missing or not a readable image");
        }

        $this->info("Thumbnails generated: {$generated}, already present: {$skipped}, failed: {$failed}.");

        return self::SUCCESS;
    }
}

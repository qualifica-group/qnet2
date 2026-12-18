<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\ExportStatus;
use App\Models\ExportRun;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Export retention (spec 0465, D-6): the files of the runs completed more than `exports.retention_days` ago are
 * deleted and the runs stay in "I miei export" as expired; the failed runs past the same window are removed.
 */
class PruneExportRuns extends Command
{
    private const int CHUNK_SIZE = 200;

    protected $signature = 'exports:prune';

    protected $description = 'Delete the export files past the retention period and the old failed exports';

    public function handle(): int
    {
        $cutoff = now()->subDays((int) config('exports.retention_days'));
        $disk = Storage::disk((string) config('exports.disk'));
        $expired = 0;

        // Step 1: completed runs past the window lose their file
        ExportRun::query()
            ->where('status', ExportStatus::Completed)
            ->where('completed_at', '<', $cutoff)
            ->chunkById(self::CHUNK_SIZE, function (Collection $runs) use ($disk, &$expired): void {
                foreach ($runs as $run) {
                    /** @var ExportRun $run */
                    if ($run->file_path !== null) {
                        $disk->delete($run->file_path);
                    }
                    $run->update(['status' => ExportStatus::Expired, 'file_path' => null]);
                    $expired++;
                }
            });

        // Step 2: failed runs past the window are removed (they never had a file)
        $removed = ExportRun::query()
            ->where('status', ExportStatus::Failed)
            ->where('created_at', '<', $cutoff)
            ->delete();

        $this->info("Expired {$expired} export(s), removed {$removed} failed export(s).");

        return self::SUCCESS;
    }
}

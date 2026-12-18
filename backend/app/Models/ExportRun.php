<?php

namespace App\Models;

use App\Enums\ExportFormat;
use App\Enums\ExportMode;
use App\Enums\ExportStatus;
use App\Models\Abstracts\BaseModel;
use Carbon\CarbonInterface;
use Database\Factories\ExportRunFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * One row per data export (spec 0014, 0465): its status, how it ran and the
 * downloadable file, listed in "I miei export". `resource` is the export kind
 * (a table domain of config/tables.php, or a key of config('exports.kinds'))
 * — NOT a foreign key, mirroring ImportRun.
 */
class ExportRun extends BaseModel
{
    /** @use HasFactory<ExportRunFactory> */
    use HasFactory;

    protected $fillable = [
        'resource',
        'label',
        'user_id',
        'status',
        'mode',
        'locale',
        'format',
        'original_filename',
        'state',
        'file_path',
        'row_count',
        'error_message',
        'completed_at',
        'downloaded_at',
    ];

    /** Spec 0465: a run is a background one until ExportRunner decides it fits the request. */
    protected $attributes = [
        'mode' => 'async',
    ];

    protected $casts = [
        'resource' => 'string',
        'status' => ExportStatus::class,
        'format' => ExportFormat::class,
        'original_filename' => 'string',
        'state' => 'array',
        'file_path' => 'string',
        'row_count' => 'int',
        'mode' => ExportMode::class,
        'completed_at' => 'datetime',
        'downloaded_at' => 'datetime',
    ];

    /**
     * When the retention removes the file (spec 0465, D-6): null until the run is completed.
     */
    public function expiresAt(): ?CarbonInterface
    {
        return $this->completed_at?->copy()->addDays((int) config('exports.retention_days'));
    }

    /**
     * Removes the run and its file (the author's delete, single or bulk).
     */
    public function deleteWithFile(): void
    {
        if ($this->file_path !== null) {
            Storage::disk((string) config('exports.disk'))->delete($this->file_path);
        }
        $this->delete();
    }

    public function hasFile(): bool
    {
        return $this->status === ExportStatus::Completed && $this->file_path !== null;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

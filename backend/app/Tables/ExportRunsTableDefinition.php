<?php

declare(strict_types=1);

namespace App\Tables;

use App\DataObjects\Enums\EnumMeta;
use App\Enums\ExportFormat;
use App\Enums\ExportStatus;
use App\Models\ExportRun;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * "I miei export" (spec 0465, D-8): every export the actor started, the newest first. baseQuery() is the only
 * visibility boundary (the actor's own runs, fail-closed without one); every signed-in user opens it. Delete is the
 * standard table delete (row and bulk), allowed on the author's runs no longer in progress; download is the page's.
 */
class ExportRunsTableDefinition extends AbstractTableDefinition
{
    /** @var array<string, string> */
    private const array STATUS_COLORS = [
        'processing' => 'amber',
        'completed' => 'green',
        'failed' => 'red',
        'expired' => 'slate',
    ];

    public function domain(): string
    {
        return 'export-runs';
    }

    /**
     * @return class-string<ExportRun>
     */
    public function modelClass(): string
    {
        return ExportRun::class;
    }

    public function authorizeViewAny(User $actor): bool
    {
        return true;
    }

    /**
     * @return Builder<ExportRun>
     */
    public function baseQuery(): Builder
    {
        /** @var User|null $actor */
        $actor = Auth::user();

        return $actor === null
            ? ExportRun::query()->whereNull('export_runs.id')
            : ExportRun::query()->where('export_runs.user_id', $actor->id);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function columns(): array
    {
        return [
            ['id' => 'label', 'label' => 'exportRuns.columns.label', 'type' => 'text', 'visible' => true, 'sortable' => true, 'filterable' => true, 'filterType' => 'text', 'searchable' => true, 'hasFilterValues' => false],
            ['id' => 'status', 'label' => 'exportRuns.columns.status', 'type' => 'badge', 'visible' => true, 'sortable' => true, 'filterable' => true, 'filterType' => 'set', 'options' => self::statusValues()],
            ['id' => 'format', 'label' => 'exportRuns.columns.format', 'type' => 'text', 'visible' => true, 'sortable' => true, 'filterable' => true, 'filterType' => 'set', 'options' => array_map(static fn (ExportFormat $format): string => $format->value, ExportFormat::cases())],
            ['id' => 'row_count', 'label' => 'exportRuns.columns.rowCount', 'type' => 'number', 'visible' => true, 'sortable' => true, 'filterable' => false, 'filterType' => null],
            ['id' => 'created_at', 'label' => 'exportRuns.columns.createdAt', 'type' => 'datetime', 'visible' => true, 'sortable' => true, 'filterable' => true, 'filterType' => 'date'],
            ['id' => 'downloaded_at', 'label' => 'exportRuns.columns.downloadedAt', 'type' => 'datetime', 'visible' => true, 'sortable' => true, 'filterable' => true, 'filterType' => 'date'],
            ['id' => 'expires_at', 'label' => 'exportRuns.columns.expiresAt', 'type' => 'datetime', 'visible' => true, 'sortable' => false, 'filterable' => false, 'filterType' => null],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function filters(): array
    {
        return [
            ['columnId' => 'label', 'type' => 'text'],
            ['columnId' => 'status', 'type' => 'set', 'options' => self::statusValues()],
            ['columnId' => 'format', 'type' => 'set', 'options' => array_map(static fn (ExportFormat $format): string => $format->value, ExportFormat::cases())],
            ['columnId' => 'created_at', 'type' => 'date'],
            ['columnId' => 'downloaded_at', 'type' => 'date'],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function actions(): array
    {
        return [
            ['key' => 'download', 'label' => 'exportRuns.actions.download', 'icon' => 'download', 'type' => 'link', 'confirm' => false],
            ['key' => 'delete', 'label' => 'actions.delete', 'icon' => 'trash', 'type' => 'danger', 'confirm' => true],
        ];
    }

    /**
     * @return array<int, array{columnId: string, direction: string}>
     */
    public function defaultSort(): array
    {
        return [['columnId' => 'created_at', 'direction' => 'desc']];
    }

    /**
     * @return array{limit: int}
     */
    public function defaultPagination(): array
    {
        return ['limit' => 25];
    }

    /**
     * @return array<int, array<string, mixed>>|null
     */
    protected function badgesFor(string $columnId, User $actor): ?array
    {
        if ($columnId !== 'status') {
            return null;
        }

        return array_map(
            static fn (string $value): array => (new EnumMeta(value: $value, label: __("exports.status.{$value}"), color: self::STATUS_COLORS[$value]))->toArray(),
            self::statusValues(),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function mapRow(User $actor, Model $row): array
    {
        /** @var ExportRun $row */
        return [
            'id' => $row->id,
            'label' => (string) ($row->label ?? $row->original_filename),
            'status' => $row->status->value,
            'format' => $row->format->value,
            'original_filename' => $row->original_filename,
            'row_count' => $row->row_count,
            'created_at' => $row->created_at,
            'downloaded_at' => $row->downloaded_at,
            'expires_at' => $row->expiresAt(),
            'is_new' => $row->hasFile() && $row->downloaded_at === null,
            'error_message' => $row->error_message,
        ];
    }

    /**
     * Download while the file is there; delete once the run is no longer in progress.
     *
     * @return array<int, string>
     */
    public function actionsFor(User $actor, Model $row): array
    {
        /** @var ExportRun $row */
        return array_values(array_filter([
            $row->hasFile() ? 'download' : null,
            $this->authorizeDelete($actor, $row) ? 'delete' : null,
        ]));
    }

    /**
     * The author's own run, once it is no longer being generated (row and bulk delete alike).
     */
    public function authorizeDelete(User $actor, Model $row): bool
    {
        /** @var ExportRun $row */
        return $row->user_id === $actor->id && $row->status !== ExportStatus::Processing;
    }

    public function deleteModel(Model $model): void
    {
        /** @var ExportRun $model */
        $model->deleteWithFile();
    }

    public function authorizeUpdate(User $actor, Model $row): bool
    {
        return false;
    }

    /**
     * @return array<int, string>
     */
    private static function statusValues(): array
    {
        return array_map(static fn (ExportStatus $status): string => $status->value, ExportStatus::cases());
    }
}

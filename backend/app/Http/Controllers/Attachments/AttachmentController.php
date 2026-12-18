<?php

namespace App\Http\Controllers\Attachments;

use App\Enums\ExportFormat;
use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Requests\Attachments\IndexAttachmentRequest;
use App\Http\Requests\Attachments\StoreAttachmentRequest;
use App\Http\Resources\AttachmentResource;
use App\Http\Resources\ExportRunResource;
use App\Models\Attachment;
use App\Models\OutboundEmail;
use App\Models\User;
use App\RichText\RichText;
use App\Services\Attachments\AttachmentPreview;
use App\Services\Attachments\LegacyAttachmentFetcher;
use App\Services\Attachments\LegacyRecordLink;
use App\Services\AttachmentService;
use App\Services\Exports\ExportRunner;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Endpoints for the polymorphic file-attachment system: list, upload,
 * metadata, authenticated download/inline view and delete.
 *
 * Thin controller: validation (FormRequest), server-side authorization
 * (AttachmentPolicy), Service call, response. No business logic, no queries.
 * The binary is never served statically — download/view stream through these
 * authorized endpoints only.
 *
 * @see AttachmentService
 */
class AttachmentController extends BaseApiController
{
    use AuthorizesRequests;

    /** The uploader's name every documents list shows next to the file. */
    private const string UPLOADER = 'uploader:id,name';

    public function __construct(
        private readonly AttachmentService $service,
        private readonly LegacyAttachmentFetcher $legacyFetcher,
        private readonly LegacyRecordLink $legacyRecordLink,
        private readonly AttachmentPreview $preview,
    ) {}

    /**
     * GET /api/attachments — list the files owned by one polymorphic owner,
     * optionally narrowed to a named collection, newest first.
     *
     * Neither the `rich_text` (spec 0128, D-6) nor the `email_attachments`
     * (spec 0175, D-8) collection is ever browsable here: an explicit
     * `collection=...` for either is refused by the policy outright, and the
     * default "no collection" query excludes both so the generic documents
     * tab never surfaces images/allegati that only belong to a field's own
     * content or to an email's own history.
     */
    public function index(IndexAttachmentRequest $request): JsonResponse
    {
        try {
            $this->authorize('viewAny', [Attachment::class, $request->validated('collection')]);
            $this->authorize('accessOwner', [Attachment::class, $request->validated('attachable_type'), $request->validated('attachable_id')]);

            $attachments = $this->ownerAttachments($request)->load([self::UPLOADER, 'uploader.avatar']);
            $response = $this->ok(AttachmentResource::collection($attachments));

            return $response->setData([...$response->getData(true), 'meta' => [
                // Spec 0343: where the owner's legacy documents can still be looked up.
                'legacy_url' => $this->legacyRecordLink->forOwner(
                    (string) $request->validated('attachable_type'),
                    (int) $request->validated('attachable_id'),
                ),
                // The Documenti tab's count badge: same rule as the grids' documents_count.
                'unread' => $this->ownerAttachmentsQuery($request)->unreadBy((int) $request->user()->getKey())->count(),
                'uploaders' => $this->uploaders($attachments),
            ]]);
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * POST /api/attachments/read — the user is looking at the owner's list:
     * every file in it becomes read for them, so the grids' `documents_count`
     * badge stops counting it. Same filters and authorization as index();
     * `data.marked` is how many files became read.
     */
    public function markRead(IndexAttachmentRequest $request): JsonResponse
    {
        try {
            $this->authorize('viewAny', [Attachment::class, $request->validated('collection')]);
            $this->authorize('accessOwner', [Attachment::class, $request->validated('attachable_type'), $request->validated('attachable_id')]);

            $marked = Attachment::markReadBy((int) $request->user()->getKey(), $this->ownerAttachmentsQuery($request));

            return $this->ok(['marked' => $marked]);
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * POST /api/attachments/archive — every document of the listed owner and
     * collection in one ZIP ("Scarica tutti", spec 0393; an export run since
     * spec 0465). Same filters and authorization as index(), plus `view` on
     * each file it packs; the run freezes the ids it was authorized for.
     */
    public function archive(IndexAttachmentRequest $request, ExportRunner $runner): JsonResponse
    {
        try {
            $this->authorize('viewAny', [Attachment::class, $request->validated('collection')]);
            $this->authorize('accessOwner', [Attachment::class, $request->validated('attachable_type'), $request->validated('attachable_id')]);

            $attachments = $this->ownerAttachments($request);

            if ($attachments->isEmpty()) {
                abort(404, 'There are no documents to download.');
            }

            $attachments->each(fn (Attachment $attachment) => $this->authorize('view', $attachment));

            $run = $runner->start(
                $request->user(),
                'attachments-archive',
                __('exports.labels.attachments-archive'),
                ExportFormat::Zip,
                __('Documents').'-'.$request->validated('attachable_id').'.zip',
                ['ids' => $attachments->modelKeys()],
            );

            return $this->created(['export_run' => new ExportRunResource($run)]);
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * POST /api/attachments — upload a file, optionally linking it to an owner.
     *
     * `collection=rich_text` is refused (D-6): those attachments are only
     * ever created by RichTextImageProcessor, inside the owning field's own
     * save transaction.
     */
    public function store(StoreAttachmentRequest $request): JsonResponse
    {
        try {
            $this->authorize('create', [Attachment::class, $request->validated('collection')]);
            $this->authorize('accessOwner', [Attachment::class, $request->validated('attachable_type'), $request->validated('attachable_id')]);

            $attachment = $this->service->store($request->user(), $request->toData());

            return $this->created(new AttachmentResource($attachment->load(self::UPLOADER)));
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * GET /api/attachments/{attachment} — file metadata.
     */
    public function show(Attachment $attachment): JsonResponse
    {
        try {
            $this->authorize('view', $attachment);

            return $this->ok(new AttachmentResource($attachment->load(self::UPLOADER)));
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__, ['attachment' => $attachment->id]);
        }
    }

    /**
     * GET /api/attachments/{attachment}/download — stream the binary.
     *
     * Returns the raw file (not JSON) on success; falls back to the standard
     * JSON error envelope when the stored object is missing or unreadable.
     */
    public function download(Attachment $attachment): StreamedResponse|JsonResponse
    {
        try {
            $this->authorize('view', $attachment);

            if ($attachment->isLegacyLink()) {
                return $this->legacyFetcher->stream($attachment, 'attachment');
            }

            $disk = Storage::disk($attachment->disk);

            if (! $disk->exists($attachment->path)) {
                abort(404, 'The requested file no longer exists.');
            }

            return $disk->download($attachment->path, $attachment->original_name);
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__, ['attachment' => $attachment->id]);
        }
    }

    /**
     * GET /api/attachments/{attachment}/preview — how to show the file in the preview dialog (spec 0437): kind only
     * for PDF and images (the browser reads /view), extracted text, spreadsheet cells, or why there is none.
     */
    public function preview(Attachment $attachment): JsonResponse
    {
        try {
            $this->authorize('view', $attachment);

            return $this->ok($this->preview->handle($attachment));
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__, ['attachment' => $attachment->id]);
        }
    }

    /**
     * GET /api/attachments/{attachment}/view — stream the binary inline, so a
     * browser/iframe renders it (e.g. PDF/image preview) instead of the
     * "Save as" prompt forced by download()'s Content-Disposition: attachment.
     *
     * Returns the raw file (not JSON) on success; falls back to the standard
     * JSON error envelope when the stored object is missing or unreadable.
     */
    public function view(Attachment $attachment): StreamedResponse|JsonResponse
    {
        try {
            $this->authorize('view', $attachment);

            if ($attachment->isLegacyLink()) {
                return $this->legacyFetcher->stream($attachment, 'inline');
            }

            $disk = Storage::disk($attachment->disk);

            if (! $disk->exists($attachment->path)) {
                abort(404, 'The requested file no longer exists.');
            }

            return $disk->response(
                $attachment->path,
                $attachment->original_name,
                ['Content-Type' => $attachment->mime_type],
                'inline',
            );
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__, ['attachment' => $attachment->id]);
        }
    }

    /**
     * The owner's files, newest first.
     *
     * @return Collection<int, Attachment>
     */
    private function ownerAttachments(IndexAttachmentRequest $request): Collection
    {
        return $this->ownerAttachmentsQuery($request)->latest()->get();
    }

    /**
     * Each distinct uploader of the list once, with the avatar the documents
     * show: an avatar is an inlined image of up to a few MB, so repeating it
     * on every file of the same person would multiply the payload.
     *
     * @param  Collection<int, Attachment>  $attachments
     * @return array<int, array{id: int, name: string, avatar_url: string|null}>
     */
    private function uploaders(Collection $attachments): array
    {
        return $attachments->pluck('uploader')->filter()->unique('id')
            ->map(fn (User $uploader): array => [
                'id' => $uploader->id,
                'name' => $uploader->name,
                'avatar_url' => $uploader->avatarDataUri(),
            ])
            ->values()
            ->all();
    }

    /**
     * The owner's files as listed by index(). Without an explicit collection
     * the closed ones (`rich_text`, `email_attachments`) are left out.
     *
     * @return Builder<Attachment>
     */
    private function ownerAttachmentsQuery(IndexAttachmentRequest $request): Builder
    {
        return Attachment::query()
            ->where('attachable_type', $request->validated('attachable_type'))
            ->where('attachable_id', $request->validated('attachable_id'))
            ->when(
                $request->filled('collection'),
                fn ($query) => $query->where('collection', $request->validated('collection')),
                fn ($query) => $query->where(fn ($excluded) => $excluded
                    ->whereNull('collection')
                    ->orWhereNotIn('collection', [
                        RichText::ATTACHMENT_COLLECTION,
                        OutboundEmail::ATTACHMENT_COLLECTION,
                    ])),
            );
    }

    /**
     * DELETE /api/attachments/{attachment} — delete metadata and binary.
     */
    public function destroy(Attachment $attachment): JsonResponse
    {
        try {
            $this->authorize('delete', $attachment);

            $this->service->delete($attachment);

            return $this->noContent();
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__, ['attachment' => $attachment->id]);
        }
    }
}

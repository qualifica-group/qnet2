<?php

declare(strict_types=1);

namespace App\Http\Controllers\Notes;

use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Requests\Notes\NoteSubjectRequest;
use App\Notes\NoteEntityRegistry;
use Illuminate\Http\JsonResponse;
use Throwable;

/**
 * GET /api/notes/subject (spec 0466): the card of the record a notes dialog is
 * open on, behind the same read gate as the thread itself (403 otherwise).
 */
class NoteSubjectController extends BaseApiController
{
    public function __construct(private readonly NoteEntityRegistry $registry) {}

    public function show(NoteSubjectRequest $request): JsonResponse
    {
        try {
            $entityType = $request->entityType();

            // Step 1: resolve the host record (404) and gate it like the thread (403)
            $record = $this->registry->findRecord($entityType, $request->entityId());
            $this->registry->assertReadable($request->user(), $entityType, $record);

            // Step 2: let the host describe it
            return $this->ok($this->registry->subjectFor($request->user(), $entityType, $record, $request->quoteId())->toArray());
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }
}

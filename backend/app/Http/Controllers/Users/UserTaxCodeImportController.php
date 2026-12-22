<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Requests\Users\ImportUserTaxCodesRequest;
use App\Imports\UserTaxCodes\UserTaxCodeImporter;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\File;
use Throwable;

/**
 * POST /api/users/tax-codes/import (spec 0468): preview (`dry_run=true`) or
 * write of the tax codes in the uploaded file.
 */
class UserTaxCodeImportController extends BaseApiController
{
    public function __construct(private readonly UserTaxCodeImporter $importer) {}

    public function __invoke(ImportUserTaxCodesRequest $request): JsonResponse
    {
        try {
            /** @var User $actor */
            $actor = $request->user();
            $path = $request->spreadsheetPath();

            try {
                return $this->ok($this->importer->handle($path, $request->isDryRun(), $actor));
            } finally {
                File::delete($path);
            }
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Services\PurchaseRequests;

use App\Authorization\AuthorizationRegistry;
use App\Authorization\FieldPermission;
use App\Models\PurchaseRequest;
use App\Models\User;
use App\Services\DocumentLayouts\Rendering\DocxToPdfConverter;

/**
 * Renders a purchase request to PDF with the fixed printout (spec 0441):
 * the same data the detail shows, without the fields the actor may not see.
 * Nothing is persisted.
 */
final class PurchaseRequestPdfRenderer
{
    public function __construct(
        private readonly PurchaseRequestService $requests,
        private readonly AuthorizationRegistry $authorization,
        private readonly PurchaseRequestDocxBuilder $builder,
        private readonly DocxToPdfConverter $pdfConverter,
    ) {}

    /**
     * @return array{filename: string, bytes: string}
     */
    public function render(PurchaseRequest $request, User $actor): array
    {
        // Step 1: the detail relations and the fields the actor may see (D-6)
        $loaded = $this->requests->detail($request);
        $visibleFields = $this->visibleFields($loaded, $actor);

        // Step 2: docx -> pdf
        $docx = $this->builder->build($loaded, $visibleFields, $actor);

        return ['filename' => "RDA-{$loaded->id}.pdf", 'bytes' => $this->pdfConverter->convert($docx)];
    }

    /**
     * @return array<int, string>
     */
    private function visibleFields(PurchaseRequest $request, User $actor): array
    {
        $permissions = $this->authorization->resolve('purchase-requests')->fieldPermissions($actor, $request);

        return array_keys(array_filter($permissions, static fn (FieldPermission $permission): bool => $permission->visible));
    }
}

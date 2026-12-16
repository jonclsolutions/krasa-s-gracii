<?php

/**
 * @file DocumentTypeController.php
 * @path app/Http/Controllers/Api/Legal/DocumentTypeController.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description The legal document types for the admin (GET, the tabs of Core → Právní dokumenty).
 * @dependencies DocumentType, CorePages, RespondsWithData (Controller).
 */

namespace App\Http\Controllers\Api\Legal;

use App\Http\Controllers\Controller;
use App\Models\Legal\DocumentType;
use App\Support\CorePages;
use Illuminate\Http\JsonResponse;

/**
 * @description Lists the legal document types (GDPR, TOS, cookies, ...), so the admin renders
 * its tabs from the `document_types` table - a new type needs no code change.
 */
class DocumentTypeController extends Controller
{
    /**
     * @description Returns every document type ordered by ID (creation order), without the documents
     *   the repository has switched off (CorePages).
     */
    public function index(): JsonResponse
    {
        $types = DocumentType::query()
            ->orderBy('id')
            ->get(['id', 'slug', 'title'])
            ->filter(fn (DocumentType $type) => CorePages::allowsDocument($type->slug))
            ->values();

        return $this->respond($types);
    }
}

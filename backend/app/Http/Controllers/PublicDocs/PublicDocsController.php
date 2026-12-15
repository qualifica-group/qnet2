<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicDocs;

use App\Http\Requests\PublicDocs\PublicDocsRequest;
use App\Services\PublicDocs\PublicDocsBuilder;
use Illuminate\Http\Response;

/**
 * GET /api/docs/llms.txt, /api/docs/llms-full.txt and /api/docs/{key}.md (spec 0461): the in-app
 * guides as text an AI can read, without sign-in. Plain text, not the JSON envelope: it is a document.
 */
class PublicDocsController
{
    /** Seconds a client or proxy may reuse a document before asking again (then usually a 304). */
    private const int MAX_AGE = 300;

    private const string TEXT_TYPE = 'text/plain; charset=UTF-8';

    private const string MARKDOWN_TYPE = 'text/markdown; charset=UTF-8';

    public function __construct(private readonly PublicDocsBuilder $builder) {}

    public function index(PublicDocsRequest $request): Response
    {
        return $this->document($request, $this->builder->index($request->docsLocale()), self::TEXT_TYPE);
    }

    public function full(PublicDocsRequest $request): Response
    {
        return $this->document($request, $this->builder->full($request->docsLocale()), self::TEXT_TYPE);
    }

    public function show(PublicDocsRequest $request, string $key): Response
    {
        $markdown = $this->builder->guide($key, $request->docsLocale());
        abort_if($markdown === null, 404);

        return $this->document($request, $markdown, self::MARKDOWN_TYPE);
    }

    private function document(PublicDocsRequest $request, string $body, string $type): Response
    {
        $response = response($body, 200, ['Content-Type' => $type]);
        $response->setEtag(md5($body))->setPublic()->setMaxAge(self::MAX_AGE);
        $response->isNotModified($request);

        return $response;
    }
}

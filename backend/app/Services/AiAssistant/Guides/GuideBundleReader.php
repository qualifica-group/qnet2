<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Guides;

use JsonException;
use RuntimeException;

/**
 * Reads the guide bundle the frontend exports (`npm run export:ai-guides`, spec 0456) once per instance.
 * The file ships with the application; a missing or broken file is a deployment fault, not a user error.
 */
final class GuideBundleReader
{
    private ?GuideBundle $bundle = null;

    public function __construct(private readonly ?string $path = null) {}

    public function bundle(): GuideBundle
    {
        return $this->bundle ??= $this->load($this->path ?? resource_path('ai-assistant/guides.json'));
    }

    private function load(string $path): GuideBundle
    {
        $json = is_file($path) ? file_get_contents($path) : false;
        if ($json === false) {
            throw new RuntimeException('The guide bundle file is missing.');
        }

        try {
            $data = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new RuntimeException('The guide bundle file is not valid JSON.');
        }

        return GuideBundle::fromArray(is_array($data) ? $data : []);
    }
}

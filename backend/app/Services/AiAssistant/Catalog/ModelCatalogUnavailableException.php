<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Catalog;

use RuntimeException;

/**
 * The service of a catalog cannot be read now (down, key missing or refused). Carries no key and no body.
 */
final class ModelCatalogUnavailableException extends RuntimeException {}

<?php

declare(strict_types=1);

namespace App\Services\FilePreview;

use RuntimeException;

/**
 * The file cannot be read for its preview (damaged, empty or too big inside): the preview answers none/unreadable.
 */
class UnreadableDocumentException extends RuntimeException {}

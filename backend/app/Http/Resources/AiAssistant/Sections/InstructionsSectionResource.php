<?php

declare(strict_types=1);

namespace App\Http\Resources\AiAssistant\Sections;

use Illuminate\Http\Resources\Json\JsonResource;

/** Instructions section: it passes through the saved sections by key and the longest text one of them can have. */
class InstructionsSectionResource extends JsonResource {}

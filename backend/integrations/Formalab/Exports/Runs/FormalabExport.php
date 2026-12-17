<?php

declare(strict_types=1);

namespace Integrations\Formalab\Exports\Runs;

/**
 * The Formalab workbooks generated in the background (user request 2026-12-17): the value is the
 * `ExportRun.resource` of their runs, which the run endpoints accept and nothing else.
 */
enum FormalabExport: string
{
    case LearnerStatements = 'formalab-learner-statements';
    case CourseSummary = 'formalab-course-summary';
}

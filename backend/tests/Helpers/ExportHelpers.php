<?php

use Illuminate\Testing\TestResponse;

/*
| Spec 0465: every export start answers 201 { export_run }; a small one is already completed and its file is
| downloaded from the unified runs endpoint.
*/

if (! function_exists('downloadStartedExport')) {
    /**
     * The file of an export written inside the request (asserts the start response first).
     */
    function downloadStartedExport(TestResponse $started): TestResponse
    {
        $run = $started->assertCreated()
            ->assertJsonPath('data.export_run.status', 'completed')
            ->assertJsonPath('data.export_run.mode', 'sync')
            ->json('data.export_run.id');

        return test()->get("/api/exports/runs/{$run}/download")->assertOk();
    }
}

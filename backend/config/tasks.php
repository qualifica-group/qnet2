<?php

/*
|--------------------------------------------------------------------------
| Task visibility (spec 0379, commessa tier)
|--------------------------------------------------------------------------
*/

return [

    // Most commessa ids the commessa tier hands to the task queries as a
    // list. The ids are resolved once per actor instead of re-running the
    // commessa visibility subquery inside every query of a grid request;
    // past this many the subquery stays, so a statement never carries an
    // unbounded id list. Sized above the whole commesse table (~17k,
    // 2026-12): with 8k commesse the list took 0.9 s per task query on
    // production MySQL, the subquery 3.4 s.
    'work_order_tier_inline_ids_limit' => 20000,

    // From this many visible commesse the tier is checked on each task row
    // (scan) instead of joining the id UNION (spec 0379 D-10). Measured on a
    // production copy, 2026-12-11: at ~15k commesse the UNION took 1.5 s per
    // task query, the scan 0.3-0.5 s; at ~3k the UNION was still faster.
    'work_order_tier_scan_threshold' => 5000,

];

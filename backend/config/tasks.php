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

];

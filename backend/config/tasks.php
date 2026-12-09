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
    // unbounded id list.
    'work_order_tier_inline_ids_limit' => 5000,

];

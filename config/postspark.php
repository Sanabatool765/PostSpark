<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Low Credit Warning Threshold
    |--------------------------------------------------------------------------
    |
    | When a user's (or a team's, if generating in a team workspace) credit
    | balance drops below this number after a generation, a low-credits
    | notification is fired — once per "low" streak, not on every generation.
    |
    */

    'low_credit_threshold' => (int) env('LOW_CREDIT_THRESHOLD', 10),

];

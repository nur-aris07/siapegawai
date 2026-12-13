<?php
return [
    // Engineering-only. Even true is rejected outside a pinned, run-owned QA schema.
    'qa_mode' => env('SG_ENTITLEMENT_QA_MODE', false),
];

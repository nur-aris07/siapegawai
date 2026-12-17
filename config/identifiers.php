<?php
return [
    // The published source must remain compatible with the unexpanded main schema.
    'mode' => env('SG_PUBLIC_IDENTIFIERS_MODE', 'legacy'),
    'schema_ready' => env('SG_PUBLIC_IDENTIFIERS_SCHEMA', false),
    'legacy_history_reads' => env('SG_PUBLIC_IDENTIFIERS_LEGACY_READS', true),
];

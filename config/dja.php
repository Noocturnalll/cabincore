<?php

/*
|--------------------------------------------------------------------------
| DJA Sync Configuration
|--------------------------------------------------------------------------
|
| Operational thresholds and category allowlists for DJA synchronization.
| Automatic keyword-based filtering has been removed so all WO/DMI entries
| pass cleanly without keyword interference, while NSRDI uses its explicit
| category column.
|
*/

return [
    // Fallback when the sheet row has no planning-station column value.
    'default_station' => env('DJA_DEFAULT_STATION', 'BTH'),

    // Sync is expected every 15 minutes; warn when the last successful run is older than this.
    'stale_after_minutes' => 20,

    // Undecided review/reject rows that have not been seen in a sync for this many days are removed.
    'review_retention_days' => 3,

    // AC Movement is mirrored every 5 minutes; warn when the last successful run is older than this.
    'ac_movement_stale_after_minutes' => 10,

    // Allowed explicit categories for NSRDI rows from the planner sheet.
    'nsrdi_categories' => ['CBM', 'PAINTING', 'CABIN', 'INTERIOR', 'CABIN MAINTENANCE', 'AOC', 'NSRDI'],
];

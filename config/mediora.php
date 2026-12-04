<?php

return [
    'alert_threshold' => (int) env('QUEUE_ALERT_THRESHOLD', 5),
    'cancel_cutoff_hours' => 2,
];

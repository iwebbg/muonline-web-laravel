<?php

return [
    /*
     * How many emails one background job sends before it hands over to the next one.
     */
    'batch_size' => (int) env('MARKETING_BATCH_SIZE', 20),

    /*
     * Pause between two batches, so the mail server's hourly limit is not exceeded.
     */
    'batch_delay_seconds' => (int) env('MARKETING_BATCH_DELAY_SECONDS', 60),

    /*
     * Sending attempts for one recipient before it is reported as failed.
     */
    'max_attempts' => 3,
];

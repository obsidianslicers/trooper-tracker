<?php

declare(strict_types=1);

return [
    // Each is used when nothing has been saved on the Admin > Plugins page.
    'posthog_key' => env('POSTHOG_KEY'),
    'posthog_host' => env('POSTHOG_HOST'),
    'clarity_project_id' => env('CLARITY_PROJECT_ID'),
];

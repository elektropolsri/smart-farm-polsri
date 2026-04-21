<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Project Feature Flags
    |--------------------------------------------------------------------------
    |
    | These toggles keep the template reusable across projects. CCTV capture
    | can be disabled globally while the rest of the monitoring UI keeps
    | working without any project-specific code changes.
    |
    */
    'cctv_capture_enabled' => env('FEATURE_CCTV_CAPTURE_ENABLED', false),
    'cctv_ffmpeg_path' => env('FEATURE_CCTV_FFMPEG_PATH', 'ffmpeg'),
];

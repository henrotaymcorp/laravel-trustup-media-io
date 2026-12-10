<?php

return [
    'media_url' => env('TRUSTUP_MEDIA_IO_URL', 'https://media.trustup.io'),
    'app_key' => env('TRUSTUP_APP_KEY'),
    'read_timeout' => (int) env('TRUSTUP_MEDIA_IO_READ_TIMEOUT', 3),
    'upload_timeout' => (int) env('TRUSTUP_MEDIA_IO_UPLOAD_TIMEOUT', 10),
];

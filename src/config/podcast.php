<?php

return [
    'title' => env('PODCAST_TITLE', 'Crawlers in Waiting'),
    'description' => env('PODCAST_DESCRIPTION', ''),
    'author' => env('PODCAST_AUTHOR', ''),
    'email' => env('PODCAST_EMAIL', ''),
    // Apple Podcasts category + optional subcategory (https://podcasters.apple.com/support/1691-apple-podcasts-categories)
    'category' => env('PODCAST_CATEGORY', 'Arts'),
    'subcategory' => env('PODCAST_SUBCATEGORY', 'Books'),
    'language' => env('PODCAST_LANGUAGE', 'en'),
    'explicit' => env('PODCAST_EXPLICIT', false),

    // Timezone the hosts think in. Publish dates are typed and displayed in this
    // zone; the database stays in UTC.
    'timezone' => env('PODCAST_TIMEZONE', 'America/Denver'),
];

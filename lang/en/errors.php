<?php

return [
    'home' => 'Back to the homepage',
    '4xx' => ['Request unavailable', 'Open the homepage and try again.'],
    '5xx' => ['Something went wrong', 'OpenBoard couldn’t load this page. Please try again in a moment.'],
    401 => ['Sign-in required', 'Sign in to continue.'],
    403 => ['Access denied', 'Your account doesn’t have access to this page.'],
    404 => ['Page not found', 'This page may have moved or been removed.'],
    405 => ['Action unavailable', 'Open the page again and try the action from there.'],
    419 => ['Page expired', 'Go back, reload the page, and try again.'],
    429 => ['Too many requests', 'Wait a moment before trying again.'],
    503 => ['Temporarily unavailable', 'OpenBoard is temporarily unavailable. Please check back shortly.'],
];

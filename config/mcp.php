<?php

declare(strict_types=1);

return [
    // Where a client may send the user back after signing in. Only Claude for now: the web, the apps and Claude Code.
    'redirect_domains' => [
        'https://claude.ai',
        'https://claude.com',
        'http://localhost',
        'http://127.0.0.1',
    ],
];

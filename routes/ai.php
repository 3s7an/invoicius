<?php

declare(strict_types=1);

use App\Mcp\Servers\LocalInvoiciusServer;
use Laravel\Mcp\Facades\Mcp;

// Started by Claude Code with "php artisan mcp:start invoicius". It skips the login, so it must never run in production.
if (app()->environment('local')) {
    Mcp::local('invoicius', LocalInvoiciusServer::class);
}

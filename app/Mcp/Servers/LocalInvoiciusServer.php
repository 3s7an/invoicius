<?php

declare(strict_types=1);

namespace App\Mcp\Servers;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

/**
 * The same server for local use, where nobody signs in: it acts as the user from the configuration.
 */
class LocalInvoiciusServer extends InvoiciusServer
{
    protected function boot(): void
    {
        $email = config('invoicius.mcp_local_user');
        $user = $email ? User::where('email', $email)->first() : null;

        if ($user === null) {
            throw new RuntimeException('Set MCP_LOCAL_USER_EMAIL to the e-mail of an existing user.');
        }

        Auth::setUser($user);
    }
}

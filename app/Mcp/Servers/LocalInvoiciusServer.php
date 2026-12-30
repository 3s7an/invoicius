<?php

declare(strict_types=1);

namespace App\Mcp\Servers;

use App\Mcp\Tools\GetInvoicePdfLinkTool;
use App\Mcp\Tools\GetInvoicePdfTool;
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

        // Here the PDF can be saved right on the user's computer.
        $this->tools = array_map(
            fn (mixed $tool): mixed => $tool === GetInvoicePdfLinkTool::class ? GetInvoicePdfTool::class : $tool,
            $this->tools,
        );
    }
}

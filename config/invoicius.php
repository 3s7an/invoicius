<?php

declare(strict_types=1);

return [
    // The public MCP server at /mcp with its OAuth sign-in. It needs the Passport keys, see docs/mcp.md.
    'mcp_web_enabled' => (bool) env('MCP_WEB_ENABLED', false),

    // The local MCP server has no login, so it works with the data of this user.
    'mcp_local_user' => env('MCP_LOCAL_USER_EMAIL'),

    // Path to a list of trusted certificates for the company registers, if the one built into PHP is outdated.
    'company_register_ca_bundle' => env('COMPANY_REGISTER_CA_BUNDLE'),
];

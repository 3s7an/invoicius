<?php

declare(strict_types=1);

return [
    // The public MCP server at /mcp with its OAuth sign-in. It needs the Passport keys, see docs/mcp.md.
    'mcp_web_enabled' => (bool) env('MCP_WEB_ENABLED', false),

    // The local MCP server has no login, so it works with the data of this user.
    'mcp_local_user' => env('MCP_LOCAL_USER_EMAIL'),

    // Path to a list of trusted certificates for the company registers, if the one built into PHP is outdated.
    'company_register_ca_bundle' => env('COMPANY_REGISTER_CA_BUNDLE'),

    // Bob, the assistant in the app.
    'chat' => [
        'enabled' => (bool) env('CHAT_ENABLED', false),
        // E-mails of the only users who see him, separated by commas. Empty means everyone.
        'only_for' => array_values(array_filter(array_map(trim(...), explode(',', mb_strtolower((string) env('CHAT_ONLY_FOR', '')))))),
        'model' => env('CHAT_MODEL', 'anthropic/claude-haiku-5.5'),

        // Dollars per million tokens on OpenRouter. A model without a price here is not used, its cost would not count.
        'prices' => [
            'anthropic/claude-haiku-5.5' => ['input' => 0.10, 'cached' => 0.01, 'output' => 0.50],
            'openai/gpt-6-luna' => ['input' => 0.10, 'cached' => 0.01, 'output' => 0.50],
            'mistralai/mistral-5-flash' => ['input' => 0.084, 'cached' => 0.01, 'output' => 0.24],
            'anthropic/claude-sonnet-5.6' => ['input' => 2.00, 'cached' => 0.10, 'output' => 10.00],
        ],

        // In dollars: once per user, and every month for all users together.
        'user_credit' => (float) env('CHAT_USER_CREDIT', 0.50),
        'monthly_limit' => (float) env('CHAT_MONTHLY_LIMIT', 15),

        'messages_per_minute' => 10,
        'decisions_per_minute' => 30,
        'max_messages' => 80,
        'keep_hours' => 24,
    ],
];

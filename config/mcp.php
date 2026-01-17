<?php

return [
    /*
    |--------------------------------------------------------------------------
    | MCP Server Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for the Model Context Protocol server integration.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Server Information
    |--------------------------------------------------------------------------
    |
    | Basic information about your MCP server.
    |
    */
    'name' => env('MCP_NAME', 'Laravel MCP Server'),
    'version' => env('MCP_VERSION', '1.0.0'),
    'description' => env('MCP_DESCRIPTION', 'Model Context Protocol server for Laravel applications'),

    /*
    |--------------------------------------------------------------------------
    | Security
    |--------------------------------------------------------------------------
    |
    | Security settings for MCP server access.
    |
    */
    'enabled' => env('MCP_ENABLED', true),
    'allowed_ips' => env('MCP_ALLOWED_IPS', '127.0.0.1,::1'),
    'require_auth' => env('MCP_REQUIRE_AUTH', false),
    'auth_token' => env('MCP_AUTH_TOKEN'),

    /*
    |--------------------------------------------------------------------------
    | Capabilities
    |--------------------------------------------------------------------------
    |
    | Configure which MCP capabilities are enabled.
    |
    */
    'capabilities' => [
        'tools' => env('MCP_TOOLS_ENABLED', true),
        'resources' => env('MCP_RESOURCES_ENABLED', true),
        'prompts' => env('MCP_PROMPTS_ENABLED', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Tools Configuration
    |--------------------------------------------------------------------------
    |
    | Configure available MCP tools.
    |
    */
    'tools' => [
        'laravel_info' => [
            'enabled' => true,
            'description' => 'Get Laravel application information',
            'sections' => ['version', 'environment', 'routes', 'config'],
        ],
        'dispatch_job' => [
            'enabled' => true,
            'description' => 'Dispatch Laravel jobs',
            'allowed_jobs' => [
                'App\\Jobs\\JobTest',
                // Add other allowed job classes here
            ],
            'default_queue' => 'default',
            'max_delay' => 3600, // 1 hour max delay
        ],
        'horizon_stats' => [
            'enabled' => true,
            'description' => 'Get Laravel Horizon statistics',
            'require_horizon' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Resources Configuration
    |--------------------------------------------------------------------------
    |
    | Configure available MCP resources.
    |
    */
    'resources' => [
        'laravel://logs' => [
            'enabled' => true,
            'name' => 'Laravel Logs',
            'description' => 'Recent Laravel application logs',
            'max_lines' => 100,
            'log_file' => 'laravel.log',
        ],
        'laravel://routes' => [
            'enabled' => true,
            'name' => 'Laravel Routes',
            'description' => 'Application routes',
            'exclude_patterns' => [
                'telescope*',
                'horizon*',
                'debugbar*',
            ],
        ],
        'laravel://config' => [
            'enabled' => true,
            'name' => 'Laravel Config',
            'description' => 'Application configuration',
            'exclude_keys' => [
                'app.key',
                'database.passwords',
                'mail.password',
                'services.*.secret',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Prompts Configuration
    |--------------------------------------------------------------------------
    |
    | Configure available MCP prompts.
    |
    */
    'prompts' => [
        'laravel_debug' => [
            'enabled' => true,
            'name' => 'Laravel Debug Assistant',
            'description' => 'Help debug Laravel application issues',
            'max_issue_length' => 1000,
        ],
        'job_creation' => [
            'enabled' => true,
            'name' => 'Job Creation Assistant',
            'description' => 'Help create a new Laravel job',
            'max_description_length' => 1000,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Logging
    |--------------------------------------------------------------------------
    |
    | Configure MCP server logging.
    |
    */
    'logging' => [
        'enabled' => env('MCP_LOGGING_ENABLED', true),
        'channel' => env('MCP_LOG_CHANNEL', 'default'),
        'level' => env('MCP_LOG_LEVEL', 'info'),
        'log_requests' => env('MCP_LOG_REQUESTS', true),
        'log_responses' => env('MCP_LOG_RESPONSES', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Rate Limiting
    |--------------------------------------------------------------------------
    |
    | Configure rate limiting for MCP requests.
    |
    */
    'rate_limiting' => [
        'enabled' => env('MCP_RATE_LIMITING_ENABLED', false),
        'max_attempts' => env('MCP_RATE_LIMIT_MAX_ATTEMPTS', 60),
        'decay_seconds' => env('MCP_RATE_LIMIT_DECAY_SECONDS', 60),
    ],

    /*
    |--------------------------------------------------------------------------
    | Custom Handlers
    |--------------------------------------------------------------------------
    |
    | Register custom MCP handlers here.
    |
    */
    'custom_tools' => [],
    'custom_resources' => [],
    'custom_prompts' => [],
];

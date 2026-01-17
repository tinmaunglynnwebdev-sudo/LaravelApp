<?php

namespace App\Http\Controllers;

use App\Services\McpServerService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class McpController extends Controller
{
    public function __construct(
        private McpServerService $mcpServer
    ) {}

    /**
     * Handle MCP requests
     */
    public function handle(Request $request): JsonResponse
    {
        return $this->mcpServer->handleRequest($request);
    }

    /**
     * Get server information
     */
    public function info(): JsonResponse
    {
        return response()->json([
            'name' => 'Laravel MCP Server',
            'version' => '1.0.0',
            'description' => 'Model Context Protocol server for Laravel applications',
            'status' => 'running',
            'timestamp' => now()->toISOString(),
            'endpoints' => [
                'POST /api/mcp' => 'Main MCP endpoint for JSON-RPC requests',
                'GET /api/mcp/info' => 'Server information',
            ],
            'capabilities' => [
                'tools' => [
                    'laravel_info' => 'Get Laravel application information',
                    'dispatch_job' => 'Dispatch Laravel jobs',
                    'horizon_stats' => 'Get Horizon statistics'
                ],
                'resources' => [
                    'laravel://logs' => 'Application logs',
                    'laravel://routes' => 'Application routes',
                    'laravel://config' => 'Application configuration'
                ],
                'prompts' => [
                    'laravel_debug' => 'Debug assistance',
                    'job_creation' => 'Job creation help'
                ]
            ]
        ]);
    }

    /**
     * Test MCP connection
     */
    public function test(): JsonResponse
    {
        return response()->json([
            'message' => 'MCP server is accessible',
            'status' => 'ok',
            'timestamp' => now()->toISOString()
        ]);
    }

    /**
     * Get available tools
     */
    public function tools(): JsonResponse
    {
        $tools = [
            [
                'name' => 'laravel_info',
                'description' => 'Get Laravel application information',
                'parameters' => [
                    'section' => [
                        'type' => 'string',
                        'enum' => ['version', 'environment', 'routes', 'config'],
                        'description' => 'Information section to retrieve'
                    ]
                ]
            ],
            [
                'name' => 'dispatch_job',
                'description' => 'Dispatch a Laravel job',
                'parameters' => [
                    'job_class' => ['type' => 'string', 'required' => true],
                    'data' => ['type' => 'string'],
                    'user_id' => ['type' => 'integer'],
                    'queue' => ['type' => 'string'],
                    'delay' => ['type' => 'integer']
                ]
            ],
            [
                'name' => 'horizon_stats',
                'description' => 'Get Laravel Horizon statistics',
                'parameters' => []
            ]
        ];

        return response()->json(['tools' => $tools]);
    }

    /**
     * Get available resources
     */
    public function resources(): JsonResponse
    {
        $resources = [
            [
                'uri' => 'laravel://logs',
                'name' => 'Laravel Logs',
                'description' => 'Recent Laravel application logs'
            ],
            [
                'uri' => 'laravel://routes',
                'name' => 'Laravel Routes',
                'description' => 'Application routes'
            ],
            [
                'uri' => 'laravel://config',
                'name' => 'Laravel Config',
                'description' => 'Application configuration'
            ]
        ];

        return response()->json(['resources' => $resources]);
    }

    /**
     * Get available prompts
     */
    public function prompts(): JsonResponse
    {
        $prompts = [
            [
                'name' => 'laravel_debug',
                'description' => 'Help debug Laravel application issues',
                'arguments' => [
                    ['name' => 'issue', 'description' => 'Describe the issue', 'required' => true]
                ]
            ],
            [
                'name' => 'job_creation',
                'description' => 'Help create a new Laravel job',
                'arguments' => [
                    ['name' => 'description', 'description' => 'Describe what the job should do', 'required' => true]
                ]
            ]
        ];

        return response()->json(['prompts' => $prompts]);
    }
}

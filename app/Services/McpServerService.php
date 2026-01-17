<?php

namespace App\Services;

use App\Services\McpMonitorService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class McpServerService
{
    private array $tools = [];
    private array $resources = [];
    private array $prompts = [];

    public function __construct(
        private McpMonitorService $monitor
    ) {
        $this->registerDefaultTools();
        $this->registerDefaultResources();
        $this->registerDefaultPrompts();
    }

    /**
     * Handle MCP request
     */
    public function handleRequest(Request $request): JsonResponse
    {
        $startTime = microtime(true);
        $data = $request->json()->all();
        
        Log::info('MCP Request received', $data);

        try {
            $result = match ($data['method'] ?? '') {
                'initialize' => $this->handleInitialize($data),
                'tools/list' => $this->handleToolsList(),
                'tools/call' => $this->handleToolCall($data),
                'resources/list' => $this->handleResourcesList(),
                'resources/read' => $this->handleResourceRead($data),
                'prompts/list' => $this->handlePromptsList(),
                'prompts/get' => $this->handlePromptGet($data),
                default => $this->createErrorResponse(-32601, 'Method not found'),
            };

            $responseTime = round((microtime(true) - $startTime) * 1000, 2);
            
            // Record successful request
            $this->monitor->recordRequest([
                'method' => $data['method'] ?? 'unknown',
                'params' => $data['params'] ?? [],
                'response_time' => $responseTime,
                'status' => 'success'
            ]);

            return response()->json($result);
        } catch (\Exception $e) {
            $responseTime = round((microtime(true) - $startTime) * 1000, 2);
            
            Log::error('MCP Error', ['error' => $e->getMessage()]);
            
            // Record failed request
            $this->monitor->recordRequest([
                'method' => $data['method'] ?? 'unknown',
                'params' => $data['params'] ?? [],
                'response_time' => $responseTime,
                'status' => 'error',
                'error' => $e->getMessage()
            ]);

            return response()->json($this->createErrorResponse(-32603, $e->getMessage()));
        }
    }

    /**
     * Handle initialization
     */
    private function handleInitialize(array $data): array
    {
        return $this->createResponse([
            'protocolVersion' => '2024-11-05',
            'capabilities' => [
                'tools' => [
                    'listChanged' => true
                ],
                'resources' => [
                    'subscribe' => true,
                    'listChanged' => true
                ],
                'prompts' => [
                    'listChanged' => true
                ]
            ],
            'serverInfo' => [
                'name' => 'Laravel MCP Server',
                'version' => '1.0.0'
            ]
        ], $data['id'] ?? null);
    }

    /**
     * Handle tools list
     */
    private function handleToolsList(): array
    {
        return $this->createResponse([
            'tools' => array_values($this->tools)
        ]);
    }

    /**
     * Handle tool call
     */
    private function handleToolCall(array $data): array
    {
        $name = $data['params']['name'] ?? '';
        $arguments = $data['params']['arguments'] ?? [];

        if (!isset($this->tools[$name])) {
            return $this->createErrorResponse(-32602, "Tool '{$name}' not found");
        }

        $tool = $this->tools[$name];
        $handler = $tool['handler'];

        try {
            $result = $handler($arguments);
            return $this->createResponse([
                'content' => [
                    [
                        'type' => 'text',
                        'text' => is_string($result) ? $result : json_encode($result, JSON_PRETTY_PRINT)
                    ]
                ]
            ], $data['id'] ?? null);
        } catch (\Exception $e) {
            return $this->createErrorResponse(-32603, "Tool execution failed: " . $e->getMessage(), $data['id'] ?? null);
        }
    }

    /**
     * Handle resources list
     */
    private function handleResourcesList(): array
    {
        return $this->createResponse([
            'resources' => array_values($this->resources)
        ]);
    }

    /**
     * Handle resource read
     */
    private function handleResourceRead(array $data): array
    {
        $uri = $data['params']['uri'] ?? '';

        if (!isset($this->resources[$uri])) {
            return $this->createErrorResponse(-32602, "Resource '{$uri}' not found");
        }

        $resource = $this->resources[$uri];
        $handler = $resource['handler'];

        try {
            $content = $handler();
            return $this->createResponse([
                'contents' => [
                    [
                        'uri' => $uri,
                        'mimeType' => $resource['mimeType'] ?? 'text/plain',
                        'text' => is_string($content) ? $content : json_encode($content, JSON_PRETTY_PRINT)
                    ]
                ]
            ], $data['id'] ?? null);
        } catch (\Exception $e) {
            return $this->createErrorResponse(-32603, "Resource read failed: " . $e->getMessage(), $data['id'] ?? null);
        }
    }

    /**
     * Handle prompts list
     */
    private function handlePromptsList(): array
    {
        return $this->createResponse([
            'prompts' => array_values($this->prompts)
        ]);
    }

    /**
     * Handle prompt get
     */
    private function handlePromptGet(array $data): array
    {
        $name = $data['params']['name'] ?? '';
        $arguments = $data['params']['arguments'] ?? [];

        if (!isset($this->prompts[$name])) {
            return $this->createErrorResponse(-32602, "Prompt '{$name}' not found");
        }

        $prompt = $this->prompts[$name];
        $handler = $prompt['handler'];

        try {
            $result = $handler($arguments);
            return $this->createResponse([
                'description' => $prompt['description'],
                'messages' => $result
            ], $data['id'] ?? null);
        } catch (\Exception $e) {
            return $this->createErrorResponse(-32603, "Prompt generation failed: " . $e->getMessage(), $data['id'] ?? null);
        }
    }

    /**
     * Register default tools
     */
    private function registerDefaultTools(): void
    {
        $this->tools['laravel_info'] = [
            'name' => 'laravel_info',
            'description' => 'Get Laravel application information',
            'inputSchema' => [
                'type' => 'object',
                'properties' => [
                    'section' => [
                        'type' => 'string',
                        'enum' => ['version', 'environment', 'routes', 'config'],
                        'description' => 'Information section to retrieve'
                    ]
                ]
            ],
            'handler' => function (array $args) {
                $section = $args['section'] ?? 'version';
                
                return match ($section) {
                    'version' => [
                        'laravel_version' => app()->version(),
                        'php_version' => PHP_VERSION,
                        'environment' => app()->environment()
                    ],
                    'environment' => [
                        'env' => app()->environment(),
                        'debug' => config('app.debug'),
                        'timezone' => config('app.timezone'),
                        'locale' => config('app.locale')
                    ],
                    'routes' => $this->getRouteInfo(),
                    'config' => [
                        'queue_connection' => config('queue.default'),
                        'cache_driver' => config('cache.default'),
                        'session_driver' => config('session.driver'),
                        'log_channel' => config('logging.default')
                    ],
                    default => 'Unknown section'
                };
            }
        ];

        $this->tools['dispatch_job'] = [
            'name' => 'dispatch_job',
            'description' => 'Dispatch a Laravel job',
            'inputSchema' => [
                'type' => 'object',
                'properties' => [
                    'job_class' => [
                        'type' => 'string',
                        'description' => 'Job class name'
                    ],
                    'data' => [
                        'type' => 'string',
                        'description' => 'Job data'
                    ],
                    'user_id' => [
                        'type' => 'integer',
                        'description' => 'User ID'
                    ],
                    'queue' => [
                        'type' => 'string',
                        'description' => 'Queue name'
                    ],
                    'delay' => [
                        'type' => 'integer',
                        'description' => 'Delay in seconds'
                    ]
                ],
                'required' => ['job_class']
            ],
            'handler' => function (array $args) {
                $jobClass = $args['job_class'];
                $data = $args['data'] ?? null;
                $userId = $args['user_id'] ?? null;
                $queue = $args['queue'] ?? 'default';
                $delay = $args['delay'] ?? 0;

                if (!class_exists($jobClass)) {
                    throw new \Exception("Job class {$jobClass} not found");
                }

                $job = new $jobClass($data, $userId);
                
                if ($delay > 0) {
                    $job->delay(now()->addSeconds($delay));
                }

                $dispatched = $job->onQueue($queue);
                
                return [
                    'message' => 'Job dispatched successfully',
                    'job_class' => $jobClass,
                    'queue' => $queue,
                    'delay' => $delay,
                    'data' => $data,
                    'user_id' => $userId
                ];
            }
        ];

        $this->tools['horizon_stats'] = [
            'name' => 'horizon_stats',
            'description' => 'Get Laravel Horizon statistics',
            'inputSchema' => [
                'type' => 'object',
                'properties' => []
            ],
            'handler' => function (array $args) {
                if (!class_exists('\Laravel\Horizon\Horizon')) {
                    return 'Horizon is not installed';
                }

                return [
                    'total_jobs' => \Laravel\Horizon\Horizon::totalJobs(),
                    'jobs_with_failures' => \Laravel\Horizon\Horizon::jobsWithFailures(),
                    'recent_jobs' => \Laravel\Horizon\Horizon::recentJobs(),
                    'queues' => \Laravel\Horizon\Horizon::queues()
                ];
            }
        ];
    }

    /**
     * Register default resources
     */
    private function registerDefaultResources(): void
    {
        $this->resources['laravel://logs'] = [
            'uri' => 'laravel://logs',
            'name' => 'Laravel Logs',
            'description' => 'Recent Laravel application logs',
            'mimeType' => 'text/plain',
            'handler' => function () {
                $logFile = storage_path('logs/laravel.log');
                if (!file_exists($logFile)) {
                    return 'No log file found';
                }

                $lines = file($logFile);
                return implode('', array_slice($lines, -50)); // Last 50 lines
            }
        ];

        $this->resources['laravel://routes'] = [
            'uri' => 'laravel://routes',
            'name' => 'Laravel Routes',
            'description' => 'Application routes',
            'mimeType' => 'application/json',
            'handler' => function () {
                return $this->getRouteInfo();
            }
        ];

        $this->resources['laravel://config'] = [
            'uri' => 'laravel://config',
            'name' => 'Laravel Config',
            'description' => 'Application configuration',
            'mimeType' => 'application/json',
            'handler' => function () {
                return [
                    'app' => config('app'),
                    'queue' => config('queue'),
                    'cache' => config('cache'),
                    'database' => config('database'),
                    'horizon' => config('horizon')
                ];
            }
        ];
    }

    /**
     * Register default prompts
     */
    private function registerDefaultPrompts(): void
    {
        $this->prompts['laravel_debug'] = [
            'name' => 'laravel_debug',
            'description' => 'Help debug Laravel application issues',
            'arguments' => [
                [
                    'name' => 'issue',
                    'description' => 'Describe the issue you are experiencing',
                    'required' => true
                ]
            ],
            'handler' => function (array $args) {
                $issue = $args['issue'] ?? '';
                
                return [
                    [
                        'role' => 'user',
                        'content' => [
                            'type' => 'text',
                            'text' => "I need help debugging a Laravel application issue.\n\nIssue: {$issue}\n\nPlease help me analyze this problem and provide solutions."
                        ]
                    ]
                ];
            }
        ];

        $this->prompts['job_creation'] = [
            'name' => 'job_creation',
            'description' => 'Help create a new Laravel job',
            'arguments' => [
                [
                    'name' => 'description',
                    'description' => 'Describe what the job should do',
                    'required' => true
                ]
            ],
            'handler' => function (array $args) {
                $description = $args['description'] ?? '';
                
                return [
                    [
                        'role' => 'user',
                        'content' => [
                            'type' => 'text',
                            'text' => "I need to create a Laravel job with the following requirements:\n\n{$description}\n\nPlease provide the complete job class code with proper error handling and logging."
                        ]
                    ]
                ];
            }
        ];
    }

    /**
     * Get route information
     */
    private function getRouteInfo(): array
    {
        $routes = [];
        $routeCollection = Route::getRoutes();

        foreach ($routeCollection as $route) {
            $routes[] = [
                'method' => implode('|', $route->methods()),
                'uri' => $route->uri(),
                'name' => $route->getName(),
                'action' => $route->getActionName(),
                'middleware' => $route->middleware()
            ];
        }

        return $routes;
    }

    /**
     * Create success response
     */
    private function createResponse(mixed $result, ?string $id = null): array
    {
        $response = [
            'jsonrpc' => '2.0',
            'result' => $result
        ];

        if ($id !== null) {
            $response['id'] = $id;
        }

        return $response;
    }

    /**
     * Create error response
     */
    private function createErrorResponse(int $code, string $message, ?string $id = null): array
    {
        $response = [
            'jsonrpc' => '2.0',
            'error' => [
                'code' => $code,
                'message' => $message
            ]
        ];

        if ($id !== null) {
            $response['id'] = $id;
        }

        return $response;
    }

    /**
     * Register custom tool
     */
    public function registerTool(string $name, array $tool): void
    {
        $this->tools[$name] = $tool;
    }

    /**
     * Register custom resource
     */
    public function registerResource(string $uri, array $resource): void
    {
        $this->resources[$uri] = $resource;
    }

    /**
     * Register custom prompt
     */
    public function registerPrompt(string $name, array $prompt): void
    {
        $this->prompts[$name] = $prompt;
    }
}

<?php

namespace App\Providers;

use App\Services\McpServerService;
use App\Services\McpMonitorService;
use Illuminate\Support\ServiceProvider;

class McpServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../../config/mcp.php',
            'mcp'
        );

        $this->app->singleton(McpServerService::class, function ($app) {
            $service = new McpServerService($app->make(McpMonitorService::class));
            
            // Register custom tools from config
            foreach (config('mcp.custom_tools', []) as $name => $tool) {
                $service->registerTool($name, $tool);
            }
            
            // Register custom resources from config
            foreach (config('mcp.custom_resources', []) as $uri => $resource) {
                $service->registerResource($uri, $resource);
            }
            
            // Register custom prompts from config
            foreach (config('mcp.custom_prompts', []) as $name => $prompt) {
                $service->registerPrompt($name, $prompt);
            }
            
            return $service;
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../../config/mcp.php' => config_path('mcp.php'),
            ], 'mcp-config');
        }

        // Load routes
        $this->loadRoutesFrom(__DIR__.'/../../routes/api/mcp.php');
    }
}

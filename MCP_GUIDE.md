# Laravel MCP (Model Context Protocol) Implementation Guide

This guide explains how to use the Laravel MCP server implementation for AI assistant integration.

## Overview

The MCP server provides a standardized way for AI assistants to interact with your Laravel application through tools, resources, and prompts.

## Setup

### 1. Configuration

The MCP server is automatically registered through the `McpServiceProvider`. Configuration is available in `config/mcp.php`.

### 2. Environment Variables

Add these to your `.env` file:

```env
# Enable/Disable MCP server
MCP_ENABLED=true

# Server Information
MCP_NAME="My Laravel App MCP"
MCP_VERSION="1.0.0"
MCP_DESCRIPTION="MCP server for my Laravel application"

# Security
MCP_ALLOWED_IPS=127.0.0.1,::1
MCP_REQUIRE_AUTH=false
MCP_AUTH_TOKEN=your-secret-token

# Capabilities
MCP_TOOLS_ENABLED=true
MCP_RESOURCES_ENABLED=true
MCP_PROMPTS_ENABLED=true

# Logging
MCP_LOGGING_ENABLED=true
MCP_LOG_CHANNEL=default
MCP_LOG_LEVEL=info
MCP_LOG_REQUESTS=true
MCP_LOG_RESPONSES=false

# Rate Limiting
MCP_RATE_LIMITING_ENABLED=false
MCP_RATE_LIMIT_MAX_ATTEMPTS=60
MCP_RATE_LIMIT_DECAY_SECONDS=60
```

## Available Endpoints

### Main MCP Endpoint
- `POST /api/mcp/` - Main JSON-RPC endpoint for MCP communication

### Information Endpoints
- `GET /api/mcp/info` - Server information and capabilities
- `GET /api/mcp/test` - Test MCP connection
- `GET /api/mcp/tools` - List available tools
- `GET /api/mcp/resources` - List available resources
- `GET /api/mcp/prompts` - List available prompts

## Available Tools

### 1. laravel_info
Get Laravel application information.

**Parameters:**
- `section` (string, required): Information section to retrieve
  - `version` - Laravel and PHP version info
  - `environment` - Environment configuration
  - `routes` - Application routes
  - `config` - Configuration settings

**Example Request:**
```json
{
  "jsonrpc": "2.0",
  "id": 1,
  "method": "tools/call",
  "params": {
    "name": "laravel_info",
    "arguments": {
      "section": "version"
    }
  }
}
```

### 2. dispatch_job
Dispatch Laravel jobs.

**Parameters:**
- `job_class` (string, required): Job class name
- `data` (string, optional): Job data
- `user_id` (integer, optional): User ID
- `queue` (string, optional): Queue name (default: 'default')
- `delay` (integer, optional): Delay in seconds

**Example Request:**
```json
{
  "jsonrpc": "2.0",
  "id": 2,
  "method": "tools/call",
  "params": {
    "name": "dispatch_job",
    "arguments": {
      "job_class": "App\\Jobs\\JobTest",
      "data": "test data",
      "user_id": 123,
      "queue": "default",
      "delay": 5
    }
  }
}
```

### 3. horizon_stats
Get Laravel Horizon statistics.

**Parameters:** None

**Example Request:**
```json
{
  "jsonrpc": "2.0",
  "id": 3,
  "method": "tools/call",
  "params": {
    "name": "horizon_stats",
    "arguments": {}
  }
}
```

## Available Resources

### 1. laravel://logs
Recent Laravel application logs.

**Example Request:**
```json
{
  "jsonrpc": "2.0",
  "id": 4,
  "method": "resources/read",
  "params": {
    "uri": "laravel://logs"
  }
}
```

### 2. laravel://routes
Application routes information.

**Example Request:**
```json
{
  "jsonrpc": "2.0",
  "id": 5,
  "method": "resources/read",
  "params": {
    "uri": "laravel://routes"
  }
}
```

### 3. laravel://config
Application configuration.

**Example Request:**
```json
{
  "jsonrpc": "2.0",
  "id": 6,
  "method": "resources/read",
  "params": {
    "uri": "laravel://config"
  }
}
```

## Available Prompts

### 1. laravel_debug
Help debug Laravel application issues.

**Parameters:**
- `issue` (string, required): Describe the issue

**Example Request:**
```json
{
  "jsonrpc": "2.0",
  "id": 7,
  "method": "prompts/get",
  "params": {
    "name": "laravel_debug",
    "arguments": {
      "issue": "My queue jobs are not processing"
    }
  }
}
```

### 2. job_creation
Help create a new Laravel job.

**Parameters:**
- `description` (string, required): Describe what the job should do

**Example Request:**
```json
{
  "jsonrpc": "2.0",
  "id": 8,
  "method": "prompts/get",
  "params": {
    "name": "job_creation",
    "arguments": {
      "description": "Create a job that sends welcome emails to new users"
    }
  }
}
```

## MCP Protocol Methods

### Initialize Connection
```json
{
  "jsonrpc": "2.0",
  "id": 1,
  "method": "initialize",
  "params": {
    "protocolVersion": "2024-11-05",
    "capabilities": {},
    "clientInfo": {
      "name": "Test Client",
      "version": "1.0.0"
    }
  }
}
```

### List Tools
```json
{
  "jsonrpc": "2.0",
  "id": 2,
  "method": "tools/list"
}
```

### List Resources
```json
{
  "jsonrpc": "2.0",
  "id": 3,
  "method": "resources/list"
}
```

### List Prompts
```json
{
  "jsonrpc": "2.0",
  "id": 4,
  "method": "prompts/list"
}
```

## Custom Extensions

### Adding Custom Tools

Create a custom tool in `config/mcp.php`:

```php
'custom_tools' => [
    'my_custom_tool' => [
        'name' => 'my_custom_tool',
        'description' => 'My custom tool description',
        'inputSchema' => [
            'type' => 'object',
            'properties' => [
                'param1' => ['type' => 'string']
            ]
        ],
        'handler' => function (array $args) {
            return 'Custom tool result: ' . ($args['param1'] ?? 'default');
        }
    ]
],
```

### Adding Custom Resources

```php
'custom_resources' => [
    'myapp://data' => [
        'uri' => 'myapp://data',
        'name' => 'My App Data',
        'description' => 'Custom application data',
        'mimeType' => 'application/json',
        'handler' => function () {
            return ['data' => 'custom data'];
        }
    ]
],
```

### Adding Custom Prompts

```php
'custom_prompts' => [
    'my_prompt' => [
        'name' => 'my_prompt',
        'description' => 'My custom prompt',
        'arguments' => [
            [
                'name' => 'input',
                'description' => 'Input for the prompt',
                'required' => true
            ]
        ],
        'handler' => function (array $args) {
            return [
                [
                    'role' => 'user',
                    'content' => [
                        'type' => 'text',
                        'text' => 'Custom prompt: ' . ($args['input'] ?? '')
                    ]
                ]
            ];
        }
    ]
],
```

## Security Considerations

1. **IP Restrictions**: Configure allowed IPs in `MCP_ALLOWED_IPS`
2. **Authentication**: Enable token-based auth with `MCP_REQUIRE_AUTH=true`
3. **Rate Limiting**: Enable rate limiting to prevent abuse
4. **Sensitive Data**: Exclude sensitive configuration from resources

## Testing

### Test MCP Connection
```bash
curl http://localhost:8000/api/mcp/test
```

### Test Server Info
```bash
curl http://localhost:8000/api/mcp/info
```

### Test Tool Call
```bash
curl -X POST http://localhost:8000/api/mcp/ \
  -H "Content-Type: application/json" \
  -d '{
    "jsonrpc": "2.0",
    "id": 1,
    "method": "tools/call",
    "params": {
      "name": "laravel_info",
      "arguments": {
        "section": "version"
      }
    }
  }'
```

## Integration with AI Assistants

To integrate with AI assistants like Claude, Cursor, or other MCP-compatible clients:

1. Configure the MCP server URL: `http://your-app.test/api/mcp`
2. Set authentication token if required
3. The AI assistant will automatically discover available tools, resources, and prompts
4. Use the tools through natural language conversation

## Troubleshooting

### Common Issues

1. **404 Errors**: Ensure routes are properly registered and MCP provider is loaded
2. **Authentication Errors**: Check `MCP_REQUIRE_AUTH` and `MCP_AUTH_TOKEN` settings
3. **IP Restrictions**: Verify `MCP_ALLOWED_IPS` includes your client IP
4. **Missing Tools**: Check configuration and ensure required services are installed

### Debug Logging

Enable MCP logging to troubleshoot issues:

```env
MCP_LOGGING_ENABLED=true
MCP_LOG_REQUESTS=true
MCP_LOG_RESPONSES=true
MCP_LOG_LEVEL=debug
```

Check logs in `storage/logs/laravel.log` for MCP-related entries.

<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class McpMonitorService
{
    private const CACHE_PREFIX = 'mcp_monitor:';
    private const STATS_TTL = 3600; // 1 hour
    private const HEALTH_TTL = 300; // 5 minutes

    /**
     * Record MCP request
     */
    public function recordRequest(array $data): void
    {
        $key = self::CACHE_PREFIX . 'requests:' . date('Y-m-d-H');
        $requests = Cache::get($key, []);
        
        $requests[] = [
            'timestamp' => now()->toISOString(),
            'method' => $data['method'] ?? 'unknown',
            'params' => $this->sanitizeParams($data['params'] ?? []),
            'response_time' => $data['response_time'] ?? 0,
            'status' => $data['status'] ?? 'success',
            'error' => $data['error'] ?? null,
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent()
        ];

        // Keep only last 100 requests per hour
        if (count($requests) > 100) {
            $requests = array_slice($requests, -100);
        }

        Cache::put($key, $requests, self::STATS_TTL);
        $this->updateHourlyStats($data);
    }

    /**
     * Update hourly statistics
     */
    private function updateHourlyStats(array $data): void
    {
        $hourKey = self::CACHE_PREFIX . 'stats:' . date('Y-m-d-H');
        $stats = Cache::get($hourKey, [
            'total_requests' => 0,
            'successful_requests' => 0,
            'failed_requests' => 0,
            'total_response_time' => 0,
            'methods' => [],
            'errors' => []
        ]);

        $stats['total_requests']++;
        $stats['total_response_time'] += $data['response_time'] ?? 0;

        if ($data['status'] === 'success') {
            $stats['successful_requests']++;
        } else {
            $stats['failed_requests']++;
            if (isset($data['error'])) {
                $errorKey = $data['error'];
                $stats['errors'][$errorKey] = ($stats['errors'][$errorKey] ?? 0) + 1;
            }
        }

        $method = $data['method'] ?? 'unknown';
        $stats['methods'][$method] = ($stats['methods'][$method] ?? 0) + 1;

        Cache::put($hourKey, $stats, self::STATS_TTL * 24); // Keep for 24 hours
    }

    /**
     * Get current health status
     */
    public function getHealthStatus(): array
    {
        $healthKey = self::CACHE_PREFIX . 'health';
        
        return Cache::remember($healthKey, self::HEALTH_TTL, function () {
            $recentStats = $this->getRecentStats(5); // Last 5 minutes
            
            $health = [
                'status' => 'healthy',
                'timestamp' => now()->toISOString(),
                'uptime' => $this->getUptime(),
                'memory_usage' => $this->getMemoryUsage(),
                'cpu_usage' => $this->getCpuUsage(),
                'recent_requests' => $recentStats['total_requests'] ?? 0,
                'error_rate' => $this->calculateErrorRate($recentStats),
                'avg_response_time' => $this->calculateAvgResponseTime($recentStats),
                'last_request' => $this->getLastRequestTime(),
                'services' => [
                    'database' => $this->checkDatabaseHealth(),
                    'cache' => $this->checkCacheHealth(),
                    'redis' => $this->checkRedisHealth(),
                    'queue' => $this->checkQueueHealth()
                ]
            ];

            // Determine overall health status
            if ($health['error_rate'] > 10) {
                $health['status'] = 'degraded';
            }
            if ($health['error_rate'] > 25 || !$health['services']['database']['status'] || !$health['services']['cache']['status']) {
                $health['status'] = 'unhealthy';
            }

            return $health;
        });
    }

    /**
     * Get monitoring dashboard data
     */
    public function getDashboardData(): array
    {
        return [
            'health' => $this->getHealthStatus(),
            'stats' => $this->getStats(),
            'recent_requests' => $this->getRecentRequests(50),
            'top_methods' => $this->getTopMethods(),
            'error_summary' => $this->getErrorSummary(),
            'performance_metrics' => $this->getPerformanceMetrics()
        ];
    }

    /**
     * Get statistics for different time periods
     */
    public function getStats(): array
    {
        return [
            'last_hour' => $this->getHourlyStats(),
            'last_24_hours' => $this->getDailyStats(),
            'last_7_days' => $this->getWeeklyStats(),
            'total' => $this->getTotalStats()
        ];
    }

    /**
     * Get recent requests
     */
    public function getRecentRequests(int $limit = 100): array
    {
        $requests = [];
        
        // Get requests from last 3 hours
        for ($i = 0; $i < 3; $i++) {
            $hour = date('Y-m-d-H', strtotime("-{$i} hours"));
            $key = self::CACHE_PREFIX . 'requests:' . $hour;
            $hourRequests = Cache::get($key, []);
            $requests = array_merge($requests, $hourRequests);
        }

        // Sort by timestamp and limit
        usort($requests, function ($a, $b) {
            return strtotime($b['timestamp']) - strtotime($a['timestamp']);
        });

        return array_slice($requests, 0, $limit);
    }

    /**
     * Get top used methods
     */
    public function getTopMethods(int $limit = 10): array
    {
        $methods = [];
        
        // Aggregate from last 24 hours
        for ($i = 0; $i < 24; $i++) {
            $hour = date('Y-m-d-H', strtotime("-{$i} hours"));
            $key = self::CACHE_PREFIX . 'stats:' . $hour;
            $stats = Cache::get($key, []);
            
            if (isset($stats['methods'])) {
                foreach ($stats['methods'] as $method => $count) {
                    $methods[$method] = ($methods[$method] ?? 0) + $count;
                }
            }
        }

        arsort($methods);
        return array_slice($methods, 0, $limit, true);
    }

    /**
     * Get error summary
     */
    public function getErrorSummary(): array
    {
        $errors = [];
        
        // Aggregate from last 24 hours
        for ($i = 0; $i < 24; $i++) {
            $hour = date('Y-m-d-H', strtotime("-{$i} hours"));
            $key = self::CACHE_PREFIX . 'stats:' . $hour;
            $stats = Cache::get($key, []);
            
            if (isset($stats['errors'])) {
                foreach ($stats['errors'] as $error => $count) {
                    $errors[$error] = ($errors[$error] ?? 0) + $count;
                }
            }
        }

        arsort($errors);
        return $errors;
    }

    /**
     * Get performance metrics
     */
    public function getPerformanceMetrics(): array
    {
        $metrics = [];
        
        // Get last 24 hours of data
        for ($i = 0; $i < 24; $i++) {
            $hour = date('Y-m-d-H', strtotime("-{$i} hours"));
            $key = self::CACHE_PREFIX . 'stats:' . $hour;
            $stats = Cache::get($key, []);
            
            if (!empty($stats)) {
                $avgTime = $stats['total_requests'] > 0 ? $stats['total_response_time'] / $stats['total_requests'] : 0;
                $metrics[] = [
                    'hour' => $hour,
                    'requests' => $stats['total_requests'],
                    'avg_response_time' => round($avgTime, 2),
                    'error_rate' => $stats['total_requests'] > 0 ? round(($stats['failed_requests'] / $stats['total_requests']) * 100, 2) : 0
                ];
            }
        }

        return array_reverse($metrics);
    }

    /**
     * Clear monitoring data
     */
    public function clearData(): void
    {
        $keys = Cache::getRedis()->keys(self::CACHE_PREFIX . '*');
        if (!empty($keys)) {
            Cache::getRedis()->del($keys);
        }
        
        Log::info('MCP monitoring data cleared');
    }

    /**
     * Get recent statistics
     */
    private function getRecentStats(int $minutes): array
    {
        $stats = [
            'total_requests' => 0,
            'successful_requests' => 0,
            'failed_requests' => 0,
            'total_response_time' => 0
        ];

        $hours = ceil($minutes / 60);
        for ($i = 0; $i < $hours; $i++) {
            $hour = date('Y-m-d-H', strtotime("-{$i} hours"));
            $key = self::CACHE_PREFIX . 'stats:' . $hour;
            $hourStats = Cache::get($key, []);
            
            $stats['total_requests'] += $hourStats['total_requests'] ?? 0;
            $stats['successful_requests'] += $hourStats['successful_requests'] ?? 0;
            $stats['failed_requests'] += $hourStats['failed_requests'] ?? 0;
            $stats['total_response_time'] += $hourStats['total_response_time'] ?? 0;
        }

        return $stats;
    }

    /**
     * Calculate error rate
     */
    private function calculateErrorRate(array $stats): float
    {
        if ($stats['total_requests'] === 0) {
            return 0;
        }
        
        return round(($stats['failed_requests'] / $stats['total_requests']) * 100, 2);
    }

    /**
     * Calculate average response time
     */
    private function calculateAvgResponseTime(array $stats): float
    {
        if ($stats['total_requests'] === 0) {
            return 0;
        }
        
        return round($stats['total_response_time'] / $stats['total_requests'], 2);
    }

    /**
     * Get last request time
     */
    private function getLastRequestTime(): ?string
    {
        $requests = $this->getRecentRequests(1);
        return $requests[0]['timestamp'] ?? null;
    }

    /**
     * Get uptime
     */
    private function getUptime(): string
    {
        $uptime = shell_exec('uptime');
        return trim($uptime ?: 'Unknown');
    }

    /**
     * Get memory usage
     */
    private function getMemoryUsage(): array
    {
        $memory = memory_get_usage(true);
        $peak = memory_get_peak_usage(true);
        
        return [
            'current' => $this->formatBytes($memory),
            'peak' => $this->formatBytes($peak),
            'current_bytes' => $memory,
            'peak_bytes' => $peak
        ];
    }

    /**
     * Get CPU usage
     */
    private function getCpuUsage(): float
    {
        $load = sys_getloadavg();
        return $load[0] ?? 0;
    }

    /**
     * Check database health
     */
    private function checkDatabaseHealth(): array
    {
        try {
            DB::connection()->getPdo();
            return ['status' => true, 'message' => 'Connected'];
        } catch (\Exception $e) {
            return ['status' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Check cache health
     */
    private function checkCacheHealth(): array
    {
        try {
            $testKey = 'health_check_' . time();
            Cache::put($testKey, 'test', 60);
            $value = Cache::get($testKey);
            Cache::forget($testKey);
            
            return ['status' => $value === 'test', 'message' => $value === 'test' ? 'Working' : 'Failed'];
        } catch (\Exception $e) {
            return ['status' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Check Redis health
     */
    private function checkRedisHealth(): array
    {
        try {
            if (config('cache.default') === 'redis') {
                $redis = Cache::getRedis();
                $redis->ping();
                return ['status' => true, 'message' => 'Connected'];
            }
            return ['status' => null, 'message' => 'Redis not configured as default cache'];
        } catch (\Exception $e) {
            return ['status' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Check queue health
     */
    private function checkQueueHealth(): array
    {
        try {
            $size = \Queue::size();
            return ['status' => true, 'message' => 'Working', 'size' => $size];
        } catch (\Exception $e) {
            return ['status' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Get hourly stats
     */
    private function getHourlyStats(): array
    {
        $key = self::CACHE_PREFIX . 'stats:' . date('Y-m-d-H');
        return Cache::get($key, []);
    }

    /**
     * Get daily stats
     */
    private function getDailyStats(): array
    {
        $stats = [
            'total_requests' => 0,
            'successful_requests' => 0,
            'failed_requests' => 0,
            'total_response_time' => 0
        ];

        for ($i = 0; $i < 24; $i++) {
            $hour = date('Y-m-d-H', strtotime("-{$i} hours"));
            $key = self::CACHE_PREFIX . 'stats:' . $hour;
            $hourStats = Cache::get($key, []);
            
            $stats['total_requests'] += $hourStats['total_requests'] ?? 0;
            $stats['successful_requests'] += $hourStats['successful_requests'] ?? 0;
            $stats['failed_requests'] += $hourStats['failed_requests'] ?? 0;
            $stats['total_response_time'] += $hourStats['total_response_time'] ?? 0;
        }

        return $stats;
    }

    /**
     * Get weekly stats
     */
    private function getWeeklyStats(): array
    {
        $stats = [
            'total_requests' => 0,
            'successful_requests' => 0,
            'failed_requests' => 0,
            'total_response_time' => 0
        ];

        for ($i = 0; $i < 168; $i++) { // 24 * 7 = 168 hours
            $hour = date('Y-m-d-H', strtotime("-{$i} hours"));
            $key = self::CACHE_PREFIX . 'stats:' . $hour;
            $hourStats = Cache::get($key, []);
            
            $stats['total_requests'] += $hourStats['total_requests'] ?? 0;
            $stats['successful_requests'] += $hourStats['successful_requests'] ?? 0;
            $stats['failed_requests'] += $hourStats['failed_requests'] ?? 0;
            $stats['total_response_time'] += $hourStats['total_response_time'] ?? 0;
        }

        return $stats;
    }

    /**
     * Get total stats
     */
    private function getTotalStats(): array
    {
        // This would typically use persistent storage for long-term stats
        return $this->getWeeklyStats();
    }

    /**
     * Sanitize parameters for logging
     */
    private function sanitizeParams(array $params): array
    {
        // Remove sensitive data from parameters
        $sensitive = ['password', 'token', 'secret', 'key', 'auth'];
        
        foreach ($sensitive as $field) {
            if (isset($params[$field])) {
                $params[$field] = '[REDACTED]';
            }
        }

        return $params;
    }

    /**
     * Format bytes to human readable
     */
    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        
        $bytes /= (1 << (10 * $pow));
        
        return round($bytes, 2) . ' ' . $units[$pow];
    }
}

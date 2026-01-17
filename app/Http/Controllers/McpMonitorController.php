<?php

namespace App\Http\Controllers;

use App\Services\McpMonitorService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class McpMonitorController extends Controller
{
    public function __construct(
        private McpMonitorService $monitor
    ) {}

    /**
     * Get health status
     */
    public function health(): JsonResponse
    {
        return response()->json($this->monitor->getHealthStatus());
    }

    /**
     * Get monitoring dashboard
     */
    public function dashboard(): JsonResponse
    {
        return response()->json($this->monitor->getDashboardData());
    }

    /**
     * Get statistics
     */
    public function stats(): JsonResponse
    {
        return response()->json($this->monitor->getStats());
    }

    /**
     * Get recent requests
     */
    public function requests(Request $request): JsonResponse
    {
        $limit = min($request->get('limit', 100), 1000);
        return response()->json($this->monitor->getRecentRequests($limit));
    }

    /**
     * Get top methods
     */
    public function methods(Request $request): JsonResponse
    {
        $limit = min($request->get('limit', 10), 100);
        return response()->json($this->monitor->getTopMethods($limit));
    }

    /**
     * Get error summary
     */
    public function errors(): JsonResponse
    {
        return response()->json($this->monitor->getErrorSummary());
    }

    /**
     * Get performance metrics
     */
    public function performance(): JsonResponse
    {
        return response()->json($this->monitor->getPerformanceMetrics());
    }

    /**
     * Clear monitoring data
     */
    public function clear(): JsonResponse
    {
        $this->monitor->clearData();
        return response()->json(['message' => 'Monitoring data cleared successfully']);
    }

    /**
     * Get monitoring page view
     */
    public function index()
    {
        return view('mcp-monitor.index');
    }
}

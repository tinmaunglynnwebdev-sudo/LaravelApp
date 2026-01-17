<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MCP Server Monitor</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .status-healthy { @apply text-green-600 bg-green-100; }
        .status-degraded { @apply text-yellow-600 bg-yellow-100; }
        .status-unhealthy { @apply text-red-600 bg-red-100; }
    </style>
</head>
<body class="bg-gray-50">
    <div class="container mx-auto px-4 py-8">
        <header class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">MCP Server Monitor</h1>
            <p class="text-gray-600 mt-2">Real-time monitoring and analytics for Laravel MCP Server</p>
        </header>

        <!-- Health Status -->
        <section class="mb-8">
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-xl font-semibold mb-4">Health Status</h2>
                <div id="health-status" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <!-- Health cards will be populated here -->
                </div>
            </div>
        </section>

        <!-- Statistics -->
        <section class="mb-8">
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-xl font-semibold mb-4">Statistics</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="text-center">
                        <div class="text-2xl font-bold text-blue-600" id="total-requests">-</div>
                        <div class="text-sm text-gray-600">Total Requests</div>
                    </div>
                    <div class="text-center">
                        <div class="text-2xl font-bold text-green-600" id="success-rate">-</div>
                        <div class="text-sm text-gray-600">Success Rate</div>
                    </div>
                    <div class="text-center">
                        <div class="text-2xl font-bold text-yellow-600" id="avg-response-time">-</div>
                        <div class="text-sm text-gray-600">Avg Response Time (ms)</div>
                    </div>
                    <div class="text-center">
                        <div class="text-2xl font-bold text-red-600" id="error-rate">-</div>
                        <div class="text-sm text-gray-600">Error Rate (%)</div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Performance Chart -->
        <section class="mb-8">
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-xl font-semibold mb-4">Performance Metrics</h2>
                <canvas id="performance-chart" width="400" height="200"></canvas>
            </div>
        </section>

        <!-- Recent Requests -->
        <section class="mb-8">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-xl font-semibold">Recent Requests</h2>
                    <button onclick="refreshData()" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">
                        Refresh
                    </button>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Time</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Method</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Response Time</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">IP</th>
                            </tr>
                        </thead>
                        <tbody id="requests-table" class="bg-white divide-y divide-gray-200">
                            <!-- Requests will be populated here -->
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- Top Methods -->
        <section class="mb-8">
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-xl font-semibold mb-4">Top Methods</h2>
                <div id="top-methods" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <!-- Methods will be populated here -->
                </div>
            </div>
        </section>
    </div>

    <script>
        let performanceChart = null;

        async function fetchData(endpoint) {
            try {
                const response = await fetch(`/api/${endpoint}`);
                return await response.json();
            } catch (error) {
                console.error(`Error fetching ${endpoint}:`, error);
                return null;
            }
        }

        async function loadHealthStatus() {
            const health = await fetchData('mcp-monitor/health');
            if (!health) return;

            const healthContainer = document.getElementById('health-status');
            healthContainer.innerHTML = `
                <div class="p-4 rounded-lg ${health.status === 'healthy' ? 'status-healthy' : health.status === 'degraded' ? 'status-degraded' : 'status-unhealthy'}">
                    <div class="text-sm font-medium">Overall Status</div>
                    <div class="text-lg font-bold">${health.status.toUpperCase()}</div>
                </div>
                <div class="p-4 rounded-lg ${health.services.database.status ? 'status-healthy' : 'status-unhealthy'}">
                    <div class="text-sm font-medium">Database</div>
                    <div class="text-lg font-bold">${health.services.database.status ? 'OK' : 'ERROR'}</div>
                </div>
                <div class="p-4 rounded-lg ${health.services.cache.status ? 'status-healthy' : 'status-unhealthy'}">
                    <div class="text-sm font-medium">Cache</div>
                    <div class="text-lg font-bold">${health.services.cache.status ? 'OK' : 'ERROR'}</div>
                </div>
                <div class="p-4 rounded-lg ${health.services.queue.status ? 'status-healthy' : 'status-unhealthy'}">
                    <div class="text-sm font-medium">Queue</div>
                    <div class="text-lg font-bold">${health.services.queue.status ? 'OK' : 'ERROR'}</div>
                </div>
            `;
        }

        async function loadDashboard() {
            const dashboard = await fetchData('mcp-monitor/dashboard');
            if (!dashboard) return;

            // Update statistics
            const stats = dashboard.stats.last_24_hours;
            document.getElementById('total-requests').textContent = stats.total_requests || 0;
            
            const successRate = stats.total_requests > 0 
                ? ((stats.successful_requests / stats.total_requests) * 100).toFixed(1)
                : 0;
            document.getElementById('success-rate').textContent = `${successRate}%`;
            
            const avgResponseTime = stats.total_requests > 0
                ? (stats.total_response_time / stats.total_requests).toFixed(0)
                : 0;
            document.getElementById('avg-response-time').textContent = avgResponseTime;
            
            const errorRate = stats.total_requests > 0
                ? ((stats.failed_requests / stats.total_requests) * 100).toFixed(1)
                : 0;
            document.getElementById('error-rate').textContent = errorRate;

            // Update performance chart
            updatePerformanceChart(dashboard.performance_metrics);

            // Update recent requests
            updateRequestsTable(dashboard.recent_requests);

            // Update top methods
            updateTopMethods(dashboard.top_methods);
        }

        function updatePerformanceChart(metrics) {
            const ctx = document.getElementById('performance-chart').getContext('2d');
            
            if (performanceChart) {
                performanceChart.destroy();
            }

            performanceChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: metrics.map(m => m.hour.split(' ')[1] || m.hour),
                    datasets: [{
                        label: 'Requests',
                        data: metrics.map(m => m.requests),
                        borderColor: 'rgb(59, 130, 246)',
                        backgroundColor: 'rgba(59, 130, 246, 0.1)',
                        yAxisID: 'y'
                    }, {
                        label: 'Response Time (ms)',
                        data: metrics.map(m => m.avg_response_time),
                        borderColor: 'rgb(34, 197, 94)',
                        backgroundColor: 'rgba(34, 197, 94, 0.1)',
                        yAxisID: 'y1'
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            type: 'linear',
                            display: true,
                            position: 'left',
                        },
                        y1: {
                            type: 'linear',
                            display: true,
                            position: 'right',
                            grid: {
                                drawOnChartArea: false,
                            },
                        }
                    }
                }
            });
        }

        function updateRequestsTable(requests) {
            const tbody = document.getElementById('requests-table');
            tbody.innerHTML = requests.slice(0, 20).map(req => `
                <tr>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${new Date(req.timestamp).toLocaleString()}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${req.method}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${req.response_time}ms</td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full ${req.status === 'success' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'}">
                            ${req.status}
                        </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${req.ip}</td>
                </tr>
            `).join('');
        }

        function updateTopMethods(methods) {
            const container = document.getElementById('top-methods');
            container.innerHTML = Object.entries(methods).slice(0, 6).map(([method, count]) => `
                <div class="p-4 bg-gray-50 rounded-lg">
                    <div class="text-lg font-semibold text-gray-900">${method}</div>
                    <div class="text-sm text-gray-600">${count} calls</div>
                </div>
            `).join('');
        }

        async function refreshData() {
            await Promise.all([
                loadHealthStatus(),
                loadDashboard()
            ]);
        }

        // Auto-refresh every 30 seconds
        setInterval(refreshData, 30000);

        // Initial load
        refreshData();
    </script>
</body>
</html>

# MCP Server Monitoring Guide

This guide explains how to monitor your Laravel MCP server using the built-in monitoring system.

## Overview

The MCP monitoring system provides real-time insights into:
- Server health status
- Request metrics and performance
- Error tracking
- Resource usage
- Service dependencies

## Monitoring Endpoints

### Health Check
- `GET /api/mcp-monitor/health` - Current health status

### Dashboard Data
- `GET /api/mcp-monitor/dashboard` - Complete dashboard data

### Statistics
- `GET /api/mcp-monitor/stats` - Historical statistics

### Request Logs
- `GET /api/mcp-monitor/requests?limit=100` - Recent requests

### Top Methods
- `GET /api/mcp-monitor/methods?limit=10` - Most used methods

### Error Summary
- `GET /api/mcp-monitor/errors` - Error breakdown

### Performance Metrics
- `GET /api/mcp-monitor/performance` - Performance data over time

### Clear Data
- `DELETE /api/mcp-monitor/clear` - Clear monitoring data

## Web Dashboard

Access the monitoring dashboard at:
- `http://localhost:8000/mcp-monitor`

The dashboard provides:
- **Real-time health status** with service checks
- **Live statistics** (requests, success rate, response times)
- **Performance charts** showing trends over time
- **Recent request logs** with filtering
- **Top methods** usage statistics
- **Auto-refresh** every 30 seconds

## Health Monitoring

The health check monitors:

### System Health
- **Overall Status**: healthy, degraded, or unhealthy
- **Uptime**: System uptime information
- **Memory Usage**: Current and peak memory consumption
- **CPU Usage**: Current system load

### Service Dependencies
- **Database**: Connection status and health
- **Cache**: Cache functionality test
- **Redis**: Redis connection (if configured)
- **Queue**: Queue system status and size

### Health Status Criteria
- **Healthy**: Error rate < 10%, all services OK
- **Degraded**: Error rate 10-25%, minor issues
- **Unhealthy**: Error rate > 25% or critical service failures

## Performance Metrics

### Request Tracking
- **Total Requests**: Count of all requests
- **Success Rate**: Percentage of successful requests
- **Error Rate**: Percentage of failed requests
- **Response Time**: Average response time in milliseconds

### Time Periods
- **Last Hour**: Recent activity
- **Last 24 Hours**: Daily statistics
- **Last 7 Days**: Weekly trends
- **Total**: All-time statistics

## Error Monitoring

### Error Tracking
- **Error Types**: Categorized by error message
- **Error Rate**: Percentage of failed requests
- **Error Trends**: Historical error patterns
- **Failed Requests**: Detailed error logs

### Common Errors
- Method not found
- Invalid parameters
- Service timeouts
- Authentication failures
- Resource access errors

## Usage Examples

### Check Server Health
```bash
curl http://localhost:8000/api/mcp-monitor/health
```

### Get Dashboard Data
```bash
curl http://localhost:8000/api/mcp-monitor/dashboard
```

### Get Recent Requests
```bash
curl http://localhost:8000/api/mcp-monitor/requests?limit=50
```

### Get Performance Metrics
```bash
curl http://localhost:8000/api/mcp-monitor/performance
```

### Clear Monitoring Data
```bash
curl -X DELETE http://localhost:8000/api/mcp-monitor/clear
```

## Data Retention

### Cache Storage
- **Request Logs**: 1 hour (100 requests per hour max)
- **Statistics**: 24 hours (hourly aggregation)
- **Health Status**: 5 minutes cache
- **Performance Data**: 24 hours of hourly metrics

### Memory Usage
- Uses Laravel Cache for efficient storage
- Automatic cleanup of old data
- Configurable retention periods

## Alerting

### Health Thresholds
- **Error Rate**: >10% (degraded), >25% (unhealthy)
- **Response Time**: Configurable thresholds
- **Service Failures**: Immediate unhealthy status
- **Memory Usage**: Monitored for leaks

### Recommended Monitoring
1. **Set up automated health checks** every minute
2. **Configure alerts** for unhealthy status
3. **Monitor error rates** for trends
4. **Track performance** degradation
5. **Watch service dependencies** closely

## Integration with External Tools

### Prometheus/Grafana
```bash
# Export metrics for Prometheus
curl http://localhost:8000/api/mcp-monitor/performance | jq .
```

### Slack Notifications
```bash
# Health check with Slack alert
if ! curl -sf http://localhost:8000/api/mcp-monitor/health | jq -e '.status == "healthy"'; then
    curl -X POST -H 'Content-type: application/json' \
        --data '{"text":"MCP Server is UNHEALTHY"}' \
        YOUR_SLACK_WEBHOOK_URL
fi
```

### Custom Dashboards
Use the dashboard API endpoint to build custom monitoring solutions:
- Real-time data streaming
- Custom alerting logic
- Integration with existing monitoring tools
- Historical data analysis

## Troubleshooting

### Common Issues

1. **No Data Showing**
   - Check if MCP server is receiving requests
   - Verify cache is working properly
   - Clear cache and restart monitoring

2. **Health Status Always Unhealthy**
   - Check database connection
   - Verify cache configuration
   - Review system resources

3. **High Error Rate**
   - Review recent error logs
   - Check MCP request format
   - Verify tool/resource availability

4. **Performance Issues**
   - Monitor response times
   - Check system resources
   - Review request patterns

### Debug Commands
```bash
# Check cache status
php artisan tinker
>>> Cache::get('mcp_monitor:health')

# Clear monitoring data
php artisan tinker
>>> app('App\Services\McpMonitorService')->clearData()

# Test monitoring service
php artisan tinker
>>> app('App\Services\McpMonitorService')->getHealthStatus()
```

## Configuration

### Environment Variables
Add to `.env` file:

```env
# Enable/disable monitoring
MCP_MONITORING_ENABLED=true

# Cache configuration
MCP_MONITOR_CACHE_TTL=3600

# Health check intervals
MCP_HEALTH_CHECK_INTERVAL=300

# Performance tracking
MCP_PERFORMANCE_TRACKING=true
```

### Custom Monitoring
Extend the monitoring system by:
1. Adding custom health checks
2. Implementing additional metrics
3. Creating custom alerting rules
4. Integrating with external systems

## Security Considerations

### Access Control
- Monitor endpoints are publicly accessible by default
- Consider adding authentication for production
- Use IP restrictions for sensitive data

### Data Privacy
- Request parameters are sanitized before logging
- Sensitive data is automatically redacted
- Consider data retention policies

### Rate Limiting
- Implement rate limiting on monitoring endpoints
- Prevent abuse of monitoring APIs
- Protect against data scraping

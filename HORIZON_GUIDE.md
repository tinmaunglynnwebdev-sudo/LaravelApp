# Laravel Horizon Job Dispatching Guide

This guide shows how to work with Laravel Horizon when dispatching jobs in your Laravel application.

## Setup Requirements

1. **Redis Configuration**: Ensure Redis is running and configured in your `.env` file
2. **Horizon Installation**: Already installed (`laravel/horizon: ^5.42`)
3. **Queue Configuration**: Set `QUEUE_CONNECTION=redis` in your `.env`

## Available Endpoints

### Basic Job Dispatching
- `GET /api/playground/test-job` - Simple job dispatch
- `GET /api/playground/test-job-with-data?data=custom&user_id=123` - Job with parameters

### Advanced Job Patterns
- `GET /api/playground/test-batch-jobs?data=batch-test&user_id=123` - Batch of jobs
- `GET /api/playground/test-chain-jobs?data=chain-test&user_id=123` - Chain of jobs

### Horizon Service Integration
- `GET /api/playground/horizon-service?action=single&data=test&user_id=123` - Single job via service
- `GET /api/playground/horizon-service?action=batch&data=test&user_id=123` - Batch jobs via service
- `GET /api/playground/horizon-service?action=chain&data=test&user_id=123` - Chain jobs via service
- `GET /api/playground/horizon-service?action=stats` - Horizon statistics

## Horizon Features Implemented

### Job Monitoring
- **Tags**: Jobs are tagged with `job-test`, `user:{id}`, and `data:{data}` for easy filtering
- **Retry Logic**: Jobs retry up to 3 times with 30-second delays
- **Timeout**: Jobs timeout after 60 seconds
- **Failure Handling**: Detailed logging on job failures

### Batch Processing
- **Batch Callbacks**: Success, failure, and completion callbacks
- **Batch Tracking**: Monitor batch progress in Horizon
- **Error Handling**: Comprehensive error logging for failed batches

### Chain Processing
- **Sequential Execution**: Jobs execute in order
- **Error Propagation**: Chain stops on first failure
- **Logging**: Detailed chain execution logging

## Horizon Dashboard Access

1. Start Horizon: `php artisan horizon`
2. Access dashboard: `http://your-app.test/horizon`
3. Monitor:
   - Job metrics and performance
   - Failed jobs and retry attempts
   - Queue throughput
   - Worker status

## Job Configuration

### JobTest Class Features
```php
// Retry configuration
public $tries = 3;
public $maxExceptions = 3;
public $retryAfter = 30;

// Timeout configuration  
public $timeout = 60;
public $failOnTimeout = true;

// Queue assignment
$this->onQueue('default');

// Horizon tags
public function tags(): array
{
    return ['job-test', 'user:' . $this->userId, 'data:' . $this->data];
}
```

## Service Layer

The `HorizonJobService` provides:
- Centralized job dispatching logic
- Horizon-specific logging and monitoring
- Statistics retrieval
- Tag monitoring capabilities

## Usage Examples

### Dispatch Single Job
```php
$jobId = $horizonService->dispatchSingleJob('test-data', 123);
```

### Dispatch Batch Jobs
```php
$batch = $horizonService->dispatchBatchJobs(['data1', 'data2', 'data3'], 123);
```

### Dispatch Chain Jobs
```php
$horizonService->dispatchChainJobs(['step1', 'step2', 'step3'], 123);
```

### Get Horizon Stats
```php
$stats = $horizonService->getHorizonStats();
```

## Monitoring Tips

1. **Watch Job Tags**: Use tags to filter jobs in Horizon dashboard
2. **Monitor Failed Jobs**: Check failure logs for debugging
3. **Track Performance**: Monitor job execution times and queue throughput
4. **Batch Monitoring**: Track batch completion rates and failures
5. **Chain Monitoring**: Ensure sequential jobs complete successfully

## Environment Configuration

Ensure your `.env` has:
```env
QUEUE_CONNECTION=redis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
```

## Commands

```bash
# Start Horizon
php artisan horizon

# Clear failed jobs
php artisan horizon:clear

# Publish Horizon assets
php artisan vendor:publish --tag=horizon-assets

# View recent jobs
php artisan horizon:recent

# View failed jobs
php artisan horizon:failed
```

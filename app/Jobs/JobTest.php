<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Laravel\Horizon\Jobs\MonitoredJob;

class JobTest implements ShouldQueue
{
    use InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     */
    public $tries = 3;

    /**
     * The maximum number of unhandled exceptions to allow before failing.
     */
    public $maxExceptions = 3;

    /**
     * The number of seconds the job can run before timing out.
     */
    public $timeout = 60;

    /**
     * Indicate if the job should be marked as failed on timeout.
     */
    public $failOnTimeout = true;

    /**
     * The number of seconds to wait before retrying the job.
     */
    public $retryAfter = 30;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public string $data = 'default',
        public ?int $userId = null
    ) {
        $this->onQueue('default');
    }

    /**
     * Get the tags that should be assigned to the job.
     */
    public function tags(): array
    {
        return ['job-test', 'user:' . $this->userId, 'data:' . $this->data];
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        info('Job test dispatch with data: ' . $this->data);
        
        // Simulate work
        sleep(2);
        
        // Log success for Horizon monitoring
        \Log::info('JobTest completed successfully', [
            'data' => $this->data,
            'user_id' => $this->userId,
            'attempt' => $this->attempts()
        ]);
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        \Log::error('JobTest failed', [
            'data' => $this->data,
            'user_id' => $this->userId,
            'attempt' => $this->attempts(),
            'exception' => $exception->getMessage()
        ]);
    }
}

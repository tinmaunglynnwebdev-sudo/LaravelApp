<?php

namespace App\Services;

use App\Jobs\JobTest;
use Illuminate\Bus\Batch;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Log;

class HorizonJobService
{
    /**
     * Dispatch a single job with Horizon monitoring
     */
    public function dispatchSingleJob(string $data = 'default', ?int $userId = null): string
    {
        $job = JobTest::dispatch($data, $userId)
            ->onQueue('default')
            ->delay(now()->addSeconds(5));

        Log::info('Single job dispatched for Horizon', [
            // 'job_id' => $job->getJobId(),
            'data' => $data,
            'user_id' => $userId
        ]);

        return '';
    }

    /**
     * Dispatch a batch of jobs with Horizon monitoring
     */
    public function dispatchBatchJobs(array $dataItems, ?int $userId = null): Batch
    {
        $jobs = collect($dataItems)->map(function ($data, $index) use ($userId) {
            return new JobTest($data, $userId);
        })->toArray();

        $batch = Bus::batch($jobs)
            ->then(function (Batch $batch) use ($dataItems, $userId) {
                Log::info('Batch completed successfully for Horizon', [
                    'batch_id' => $batch->id,
                    'total_jobs' => $batch->totalJobs,
                    'data_items' => $dataItems,
                    'user_id' => $userId
                ]);
            })
            ->catch(function (Batch $batch, \Throwable $e) use ($dataItems, $userId) {
                Log::error('Batch failed for Horizon', [
                    'batch_id' => $batch->id,
                    'failed_jobs' => $batch->failedJobs,
                    'data_items' => $dataItems,
                    'user_id' => $userId,
                    'error' => $e->getMessage()
                ]);
            })
            ->finally(function (Batch $batch) use ($dataItems, $userId) {
                Log::info('Batch finished for Horizon', [
                    'batch_id' => $batch->id,
                    'processed_jobs' => $batch->processedJobs(),
                    'data_items' => $dataItems,
                    'user_id' => $userId
                ]);
            })
            ->onQueue('default')
            ->dispatch();

        return $batch;
    }

    /**
     * Dispatch a chain of jobs with Horizon monitoring
     */
    public function dispatchChainJobs(array $dataItems, ?int $userId = null): void
    {
        $jobs = collect($dataItems)->map(function ($data, $index) use ($userId) {
            return new JobTest($data . '-step' . ($index + 1), $userId);
        })->toArray();

        Bus::chain($jobs)
            ->catch(function (\Throwable $e) use ($dataItems, $userId) {
                Log::error('Job chain failed for Horizon', [
                    'data_items' => $dataItems,
                    'user_id' => $userId,
                    'error' => $e->getMessage()
                ]);
            })
            ->onQueue('default')
            ->dispatch();
    }

    /**
     * Get Horizon job statistics
     */
    public function getHorizonStats(): array
    {
        return [
            'total_jobs' => \Laravel\Horizon\Horizon::totalJobs(),
            'failed_jobs' => \Laravel\Horizon\Horizon::jobsWithFailures(),
            'recent_jobs' => \Laravel\Horizon\Horizon::recentJobs(),
            'queues' => \Laravel\Horizon\Horizon::queues(),
        ];
    }

    /**
     * Monitor specific job tags in Horizon
     */
    public function monitorJobTags(array $tags): void
    {
        foreach ($tags as $tag) {
            Log::info('Monitoring job tag for Horizon', ['tag' => $tag]);
        }
    }
}

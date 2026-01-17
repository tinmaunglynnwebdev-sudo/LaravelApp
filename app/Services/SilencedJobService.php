<?php

namespace App\Services;

use App\Jobs\JobTest;
use Illuminate\Support\Facades\Config;

class SilencedJobService
{
    /**
     * Dynamically silence jobs by class
     */
    public function silenceJob(string $jobClass): void
    {
        $silencedJobs = Config::get('horizon.silenced', []);
        
        if (!in_array($jobClass, $silencedJobs)) {
            $silencedJobs[] = $jobClass;
            Config::set('horizon.silenced', $silencedJobs);
        }
    }

    /**
     * Dynamically silence jobs by tag
     */
    public function silenceJobsByTag(string $tag): void
    {
        $silencedTags = Config::get('horizon.silenced_tags', []);
        
        if (!in_array($tag, $silencedTags)) {
            $silencedTags[] = $tag;
            Config::set('horizon.silenced_tags', $silencedTags);
        }
    }

    /**
     * Create a silenced version of JobTest
     */
    public function dispatchSilencedJob(string $data = 'silenced', ?int $userId = null): string
    {
        // Temporarily silence this job
        $this->silenceJob(JobTest::class);
        $this->silenceJobsByTag('job-test');
        
        // Dispatch the job
        $job = JobTest::dispatch($data, $userId)
            ->onQueue('default');

        return $job->getJobId();
    }

    /**
     * Check if a job is silenced
     */
    public function isJobSilenced(string $jobClass): bool
    {
        return in_array($jobClass, Config::get('horizon.silenced', []));
    }

    /**
     * Check if a tag is silenced
     */
    public function isTagSilenced(string $tag): bool
    {
        return in_array($tag, Config::get('horizon.silenced_tags', []));
    }

    /**
     * Get all silenced jobs and tags
     */
    public function getSilencedItems(): array
    {
        return [
            'jobs' => Config::get('horizon.silenced', []),
            'tags' => Config::get('horizon.silenced_tags', []),
        ];
    }

    /**
     * Remove job from silenced list
     */
    public function unsilenceJob(string $jobClass): void
    {
        $silencedJobs = Config::get('horizon.silenced', []);
        $silencedJobs = array_diff($silencedJobs, [$jobClass]);
        Config::set('horizon.silenced', array_values($silencedJobs));
    }

    /**
     * Remove tag from silenced list
     */
    public function unsilenceTag(string $tag): void
    {
        $silencedTags = Config::get('horizon.silenced_tags', []);
        $silencedTags = array_diff($silencedTags, [$tag]);
        Config::set('horizon.silenced_tags', array_values($silencedTags));
    }
}

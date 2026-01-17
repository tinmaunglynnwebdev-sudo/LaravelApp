<?php

use App\Jobs\JobTest;
use App\Services\HorizonJobService;
use App\Services\SilencedJobService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('welcome', function (Request $request) {
    $welcomeName = $request->input('name', 'MT');
    return response()->json(['message' => 'Welcome, ' . $welcomeName]);
});

Route::get('/test-job', function() {
    JobTest::dispatch();
    return 'Welcome Test Job';
});

Route::get('/test-job-with-data', function(Request $request) {
    $data = $request->input('data', 'test-data');
    $userId = $request->input('user_id', 1);
    
    // Dispatch with specific queue and delay
    JobTest::dispatch($data, $userId)
        ->onQueue('default')
        ->delay(now()->addSeconds(5));
    
    return response()->json([
        'message' => 'Job dispatched with data',
        'data' => $data,
        'user_id' => $userId
    ]);
});

Route::get('/test-batch-jobs', function(Request $request) {
    $data = $request->input('data', 'batch-test');
    $userId = $request->input('user_id');
    
    // Create a batch of jobs for Horizon monitoring
    $batch = [
        new JobTest($data . '-1', $userId),
        new JobTest($data . '-2', $userId),
        new JobTest($data . '-3', $userId),
    ];
    
    \Bus::batch($batch)
        ->then(function ($batch) use ($data, $userId) {
            \Log::info('Batch completed successfully', [
                'batch_id' => $batch->id,
                'data' => $data,
                'user_id' => $userId
            ]);
        })
        ->catch(function ($batch, \Throwable $e) use ($data, $userId) {
            \Log::error('Batch failed', [
                'batch_id' => $batch->id,
                'data' => $data,
                'user_id' => $userId,
                'error' => $e->getMessage()
            ]);
        })
        ->finally(function ($batch) use ($data, $userId) {
            \Log::info('Batch finished', [
                'batch_id' => $batch->id,
                'data' => $data,
                'user_id' => $userId
            ]);
        })
        ->onQueue('default')
        ->dispatch();
    
    return response()->json([
        'message' => 'Batch of jobs dispatched',
        'batch_id' => $batch->id,
        'data' => $data,
        'user_id' => $userId
    ]);
});

Route::get('/test-chain-jobs', function(Request $request) {
    $data = $request->input('data', 'chain-test');
    $userId = $request->input('user_id', 1);
    
    // Create a chain of jobs
    \Bus::chain([
        new JobTest($data . '-step1', $userId),
        new JobTest($data . '-step2', $userId),
        new JobTest($data . '-step3', $userId),
    ])
    ->catch(function (\Throwable $e) use ($data, $userId) {
        \Log::error('Job chain failed', [
            'data' => $data,
            'user_id' => $userId,
            'error' => $e->getMessage()
        ]);
    })
    ->onQueue('default')
    ->dispatch();
    
    return response()->json([
        'message' => 'Chain of jobs dispatched',
        'data' => $data,
        'user_id' => $userId
    ]);
});

Route::get('/horizon-service', function(HorizonJobService $horizonService, Request $request) {
    $action = $request->input('action', 'single');
    $data = $request->input('data', 'horizon-test');
    $userId = $request->input('user_id', 1);
    
    switch ($action) {
        case 'single':
            $jobId = $horizonService->dispatchSingleJob($data, $userId);
            return response()->json([
                'message' => 'Single job dispatched via service',
                'job_id' => $jobId,
                'data' => $data,
                'user_id' => $userId
            ]);
            
        case 'batch':
            $dataItems = [
                $data . '-batch-1',
                $data . '-batch-2', 
                $data . '-batch-3'
            ];
            $batch = $horizonService->dispatchBatchJobs($dataItems, $userId);
            return response()->json([
                'message' => 'Batch jobs dispatched via service',
                'batch_id' => $batch->id,
                'total_jobs' => $batch->totalJobs,
                'data_items' => $dataItems,
                'user_id' => $userId
            ]);
            
        case 'chain':
            $dataItems = [
                $data . '-chain-1',
                $data . '-chain-2',
                $data . '-chain-3'
            ];
            $horizonService->dispatchChainJobs($dataItems, $userId);
            return response()->json([
                'message' => 'Chain jobs dispatched via service',
                'data_items' => $dataItems,
                'user_id' => $userId
            ]);
            
        case 'stats':
            $stats = $horizonService->getHorizonStats();
            return response()->json([
                'message' => 'Horizon statistics',
                'stats' => $stats
            ]);
            
        default:
            return response()->json(['error' => 'Invalid action'], 400);
    }
});

Route::get('/silenced-job', function(SilencedJobService $silencedService, Request $request) {
    $data = $request->input('data', 'silenced-test');
    $userId = $request->input('user_id', 1);
    
    $jobId = $silencedService->dispatchSilencedJob($data, $userId);
    
    return response()->json([
        'message' => 'Silenced job dispatched',
        'job_id' => $jobId,
        'data' => $data,
        'user_id' => $userId,
        'note' => 'This job will not appear in Horizon completed jobs list'
    ]);
});

Route::get('/silence-management', function(SilencedJobService $silencedService, Request $request) {
    $action = $request->input('action', 'list');
    
    switch ($action) {
        case 'list':
            $silenced = $silencedService->getSilencedItems();
            return response()->json([
                'message' => 'Current silenced items',
                'silenced' => $silenced
            ]);
            
        case 'silence-job':
            $jobClass = $request->input('job_class', 'App\\Jobs\\JobTest');
            $silencedService->silenceJob($jobClass);
            return response()->json([
                'message' => 'Job silenced',
                'job_class' => $jobClass
            ]);
            
        case 'silence-tag':
            $tag = $request->input('tag', 'job-test');
            $silencedService->silenceJobsByTag($tag);
            return response()->json([
                'message' => 'Tag silenced',
                'tag' => $tag
            ]);
            
        case 'unsilence-job':
            $jobClass = $request->input('job_class', 'App\\Jobs\\JobTest');
            $silencedService->unsilenceJob($jobClass);
            return response()->json([
                'message' => 'Job unsilenced',
                'job_class' => $jobClass
            ]);
            
        case 'unsilence-tag':
            $tag = $request->input('tag', 'job-test');
            $silencedService->unsilenceTag($tag);
            return response()->json([
                'message' => 'Tag unsilenced',
                'tag' => $tag
            ]);
            
        case 'check':
            $jobClass = $request->input('job_class', 'App\\Jobs\\JobTest');
            $tag = $request->input('tag', 'job-test');
            
            return response()->json([
                'message' => 'Silence status check',
                'job_silenced' => $silencedService->isJobSilenced($jobClass),
                'tag_silenced' => $silencedService->isTagSilenced($tag),
                'job_class' => $jobClass,
                'tag' => $tag
            ]);
            
        default:
            return response()->json(['error' => 'Invalid action'], 400);
    }
});

Route::get('status', function () {
    return response()->json(['status' => 'API is running']);
});

Route::get('/', function () {
    return response()->json(['message' => 'Hello World']);
});
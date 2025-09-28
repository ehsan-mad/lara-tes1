<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaskBatchRequest;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TaskController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = (int) min(max($request->integer('per_page', 15), 1), 100);

        $tasks = Task::query()
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->boolean('only_completed'), fn ($query) => $query->whereNotNull('completed_at'))
            ->with('user')
            ->latest('id')
            ->paginate($perPage)
            ->appends($request->query());

        return TaskResource::collection($tasks);
    }

    public function store(StoreTaskRequest $request): JsonResponse
    {
        $payload = $request->validatedTask();

        if (($payload['status'] ?? 'pending') === 'completed' && empty($payload['completed_at'])) {
            $payload['completed_at'] = now();
        }

        $task = Task::query()->create($payload);
        $task->load('user');

        return (new TaskResource($task))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Task $task): TaskResource
    {
        return new TaskResource($task->load('user'));
    }

    public function update(UpdateTaskRequest $request, Task $task): TaskResource
    {
        $payload = $request->validatedTask();

        if (array_key_exists('status', $payload) && $payload['status'] === 'completed' && empty($payload['completed_at'])) {
            $payload['completed_at'] = now();
        }

        if (array_key_exists('status', $payload) && $payload['status'] !== 'completed') {
            $payload['completed_at'] = $payload['completed_at'] ?? null;
        }

        $task->fill($payload);
        $task->save();

        return new TaskResource($task->refresh()->load('user'));
    }

    public function destroy(Task $task): JsonResponse
    {
        $task->delete();

        return response()->json(null, 204);
    }

    public function storeBatch(StoreTaskBatchRequest $request): JsonResponse
    {
        $startedAt = microtime(true);
        $now = now();

        $records = collect($request->validatedTasks())
            ->map(function (array $task) use ($now): array {
                $status = $task['status'] ?? 'pending';
                $completedAt = $task['completed_at'] ?? null;

                if ($status === 'completed' && $completedAt === null) {
                    $completedAt = $now;
                }

                return array_merge($task, [
                    'ulid' => (string) Str::ulid(),
                    'completed_at' => $completedAt,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            });

        if ($records->isEmpty()) {
            return response()->json([
                'data' => [],
                'meta' => [
                    'inserted' => 0,
                    'duration_ms' => round((microtime(true) - $startedAt) * 1000, 2),
                ],
            ]);
        }

        DB::transaction(function () use ($records): void {
            Task::query()->insert($records->all());
        });

        $tasks = Task::query()
            ->whereIn('ulid', $records->pluck('ulid'))
            ->with('user')
            ->orderBy('id')
            ->get();

        $durationMs = round((microtime(true) - $startedAt) * 1000, 2);

        return response()->json([
            'data' => TaskResource::collection($tasks)->resolve(),
            'meta' => [
                'inserted' => $tasks->count(),
                'duration_ms' => $durationMs,
            ],
        ], 201);
    }
}

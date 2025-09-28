<?php

use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Carbon;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\postJson;

test('it creates multiple tasks in a single request', function () {
    $user = User::factory()->create();

    $payload = [
        'tasks' => [
            [
                'title' => 'Draft launch checklist',
                'description' => 'Compile launch requirements and owners',
                'due_date' => Carbon::now()->addDays(3)->toDateString(),
                'priority' => 2,
            ],
            [
                'title' => 'QA automation sweep',
                'status' => 'completed',
                'user_id' => $user->id,
            ],
        ],
    ];

    $response = postJson('/api/tasks/batch', $payload);

    $response
        ->assertCreated()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.inserted', 2)
        ->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'ulid',
                    'title',
                    'description',
                    'status',
                    'priority',
                    'due_date',
                    'completed_at',
                    'user_id',
                    'assignee',
                    'created_at',
                    'updated_at',
                ],
            ],
            'meta' => ['inserted', 'duration_ms'],
        ]);

    $data = collect($response->json('data'));
    $completed = $data->firstWhere('title', 'QA automation sweep');

    expect($completed['completed_at'])->not->toBeNull();

    assertDatabaseHas('tasks', [
        'title' => 'Draft launch checklist',
        'priority' => 2,
    ]);

    assertDatabaseHas('tasks', [
        'title' => 'QA automation sweep',
        'status' => 'completed',
        'user_id' => $user->id,
    ]);

    expect(Task::query()->count())->toBe(2);
});

test('it rejects invalid batches', function () {
    $response = postJson('/api/tasks/batch', [
        'tasks' => [
            [
                'title' => '',
                'priority' => 6,
            ],
        ],
    ]);

    $response
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['tasks.0.title', 'tasks.0.priority']);
});

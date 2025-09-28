<?php

use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Testing\Fluent\AssertableJson;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertDatabaseMissing;
use function Pest\Laravel\deleteJson;
use function Pest\Laravel\getJson;
use function Pest\Laravel\patchJson;
use function Pest\Laravel\postJson;

beforeEach(function (): void {
    $this->user = User::factory()->create();
});

test('it lists tasks with pagination metadata', function () {
    Task::factory()->count(3)->create();

    $response = getJson('/api/tasks');

    $response
        ->assertOk()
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
            'links',
            'meta',
        ]);
});

test('it creates a task', function () {
    $payload = [
        'title' => 'Draft product spec',
        'description' => 'Outline requirements for v2',
        'due_date' => Carbon::now()->addWeek()->toDateString(),
        'priority' => 1,
        'status' => 'pending',
        'user_id' => $this->user->id,
    ];

    $response = postJson('/api/tasks', $payload);

    $response
        ->assertCreated()
        ->assertJsonPath('data.title', 'Draft product spec')
        ->assertJsonPath('data.assignee.id', $this->user->id);

    assertDatabaseHas('tasks', [
        'title' => 'Draft product spec',
        'user_id' => $this->user->id,
    ]);
});

test('it shows a single task', function () {
    $task = Task::factory()->for($this->user)->create([
        'title' => 'Run regression suite',
        'status' => 'in_progress',
    ]);

    $response = getJson("/api/tasks/{$task->id}");

    $response
        ->assertOk()
        ->assertJsonPath('data.title', 'Run regression suite')
        ->assertJsonPath('data.assignee.id', $this->user->id);
});

test('it updates a task and marks completion automatically', function () {
    $task = Task::factory()->create([
        'status' => 'in_progress',
        'completed_at' => null,
    ]);

    $response = patchJson("/api/tasks/{$task->id}", [
        'status' => 'completed',
    ]);

    $response
        ->assertOk()
        ->assertJson(fn (AssertableJson $json) => $json
            ->where('data.status', 'completed')
            ->whereNotNull('data.completed_at')
            ->etc()
        );

    assertDatabaseHas('tasks', [
        'id' => $task->id,
        'status' => 'completed',
    ]);
});

test('it deletes a task', function () {
    $task = Task::factory()->create();

    $response = deleteJson("/api/tasks/{$task->id}");

    $response->assertNoContent();

    assertDatabaseMissing('tasks', [
        'id' => $task->id,
    ]);
});

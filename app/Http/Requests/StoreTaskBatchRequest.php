<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTaskBatchRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'tasks' => ['required', 'array', 'min:1', 'max:50'],
            'tasks.*.title' => ['required', 'string', 'max:255'],
            'tasks.*.description' => ['nullable', 'string'],
            'tasks.*.due_date' => ['nullable', 'date'],
            'tasks.*.status' => ['nullable', 'string', Rule::in(self::ALLOWED_STATUSES)],
            'tasks.*.priority' => ['nullable', 'integer', 'between:1,5'],
            'tasks.*.user_id' => ['nullable', 'integer', 'exists:users,id'],
            'tasks.*.completed_at' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function validatedTasks(): array
    {
        $payload = $this->validated('tasks');

        return collect($payload)
            ->map(function (array $task): array {
                return [
                    'title' => $task['title'],
                    'description' => $task['description'] ?? null,
                    'due_date' => $task['due_date'] ?? null,
                    'status' => $task['status'] ?? 'pending',
                    'priority' => $task['priority'] ?? 3,
                    'user_id' => $task['user_id'] ?? null,
                    'completed_at' => $task['completed_at'] ?? null,
                ];
            })
            ->all();
    }

    /**
     * @var list<string>
     */
    private const ALLOWED_STATUSES = [
        'pending',
        'in_progress',
        'completed',
    ];
}

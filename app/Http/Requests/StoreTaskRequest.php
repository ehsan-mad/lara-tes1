<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTaskRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'due_date' => ['nullable', 'date'],
            'status' => ['nullable', 'string', Rule::in(self::ALLOWED_STATUSES)],
            'priority' => ['nullable', 'integer', 'between:1,5'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'completed_at' => ['nullable', 'date'],
        ];
    }

    public function validatedTask(): array
    {
        $task = $this->validated();

        return [
            'title' => $task['title'],
            'description' => $task['description'] ?? null,
            'due_date' => $task['due_date'] ?? null,
            'status' => $task['status'] ?? 'pending',
            'priority' => $task['priority'] ?? 3,
            'user_id' => $task['user_id'] ?? null,
            'completed_at' => $task['completed_at'] ?? null,
        ];
    }

    private const ALLOWED_STATUSES = [
        'pending',
        'in_progress',
        'completed',
    ];
}

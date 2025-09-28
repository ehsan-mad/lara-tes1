<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTaskRequest extends FormRequest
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
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'due_date' => ['sometimes', 'nullable', 'date'],
            'status' => ['sometimes', 'nullable', 'string', Rule::in(self::ALLOWED_STATUSES)],
            'priority' => ['sometimes', 'nullable', 'integer', 'between:1,5'],
            'user_id' => ['sometimes', 'nullable', 'integer', 'exists:users,id'],
            'completed_at' => ['sometimes', 'nullable', 'date'],
        ];
    }

    public function validatedTask(): array
    {
        return collect($this->validated())
            ->only([
                'title',
                'description',
                'due_date',
                'status',
                'priority',
                'user_id',
                'completed_at',
            ])
            ->all();
    }

    private const ALLOWED_STATUSES = [
        'pending',
        'in_progress',
        'completed',
    ];
}

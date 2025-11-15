<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'owner_id' => 'required|integer|exists:users,id',
            'status' => 'nullable|in:pending,in_progress,completed',
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'The title is required.',
            'title.max' => 'The title may not be greater than 255 characters.',
            'owner_id.required' => 'The owner ID is required.',
            'owner_id.exists' => 'The selected owner does not exist.',
            'status.in' => 'The status must be one of: pending, in_progress, completed.',
        ];
    }
}


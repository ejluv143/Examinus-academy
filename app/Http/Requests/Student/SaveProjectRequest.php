<?php

namespace App\Http\Requests\Student;

use App\Enums\ProjectCategory;
use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isStudent();
    }

    /** A draft may be saved half-filled; submitting checks that everything is there. */
    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', Rule::enum(ProjectCategory::class)],
            'scope' => ['nullable', 'string', 'max:5000'],
            'limitations' => ['nullable', 'string', 'max:5000'],
            'plan' => ['nullable', 'string', 'max:8000'],
            'adviser_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', UserRole::Faculty->value)],
        ];
    }
}

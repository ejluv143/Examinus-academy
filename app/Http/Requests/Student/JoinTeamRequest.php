<?php

namespace App\Http\Requests\Student;

use App\Enums\TeamRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class JoinTeamRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isStudent();
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'size:8'],
            'role' => ['required', Rule::enum(TeamRole::class)],
        ];
    }
}

<?php

namespace App\Http\Requests\Student;

use App\Enums\TeamRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTeamRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isStudent();
    }

    public function rules(): array
    {
        return [
            'alias' => ['required', 'string', 'min:3', 'max:60'],
            'role' => ['required', Rule::enum(TeamRole::class)],
        ];
    }
}

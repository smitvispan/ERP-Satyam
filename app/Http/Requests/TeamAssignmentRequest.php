<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TeamAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'Admin';
    }

    public function rules(): array
    {
        if ($this->isMethod('delete')) {
            return [];
        }

        return [
            'is_active' => ['sometimes', 'boolean'],
            'plant_id' => ['required_with:department_id', 'nullable', 'integer', Rule::exists('plants', 'id')->where('is_active', true)],
            'department_id' => ['present_with:plant_id', 'nullable', 'integer', Rule::exists('departments', 'id')->where('plant_id', $this->integer('plant_id'))->where('is_active', true)],
        ];
    }
}

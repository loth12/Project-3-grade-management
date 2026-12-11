<?php

namespace App\Http\Requests;

use App\Models\Specialization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSpecializationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'ADMIN';
    }

    public function rules(): array
    {
        $specialization = $this->route('specialization');

        $educationProgramId = $this->input(
            'education_program_id',
            $specialization->education_program_id
        );

        return [
            'education_program_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:education_programs,id',
            ],

            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],

            'code' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('specializations', 'code')
                    ->where('education_program_id', $educationProgramId)
                    ->ignore($specialization->id),
            ],

            'description' => [
                'sometimes',
                'nullable',
                'string',
            ],

            'is_active' => [
                'sometimes',
                'required',
                'boolean:strict',
            ],

            'display_order' => [
                'sometimes',
                'required',
                'integer',
                'min:0',
            ],
        ];
    }
}

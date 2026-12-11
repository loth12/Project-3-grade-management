<?php

namespace App\Http\Requests;

use App\Models\EducationProgram;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEducationProgramRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'ADMIN';
    }

    public function rules(): array
    {
        $educationProgram = $this->route('education_program');

        return [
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
                Rule::unique('education_programs', 'code')
                    ->ignore(
                        $educationProgram instanceof EducationProgram
                            ? $educationProgram->id
                            : $educationProgram
                    ),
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
        ];
    }
}

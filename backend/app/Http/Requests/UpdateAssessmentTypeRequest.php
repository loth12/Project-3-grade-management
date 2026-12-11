<?php

namespace App\Http\Requests;

use App\Models\AssessmentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAssessmentTypeRequest extends FormRequest
{
    /**
     * Seul l'administrateur modifie un type d'évaluation (403 sinon).
     */
    public function authorize(): bool
    {
        return AssessmentType::canBeWrittenBy($this->user());
    }

    /**
     * Le nom reste unique, mais on ignore le type modifié lui-même :
     * sinon renvoyer le même nom serait refusé comme "déjà utilisé".
     */
    public function rules(): array
    {
        return [
            'name' => [
                'sometimes', 'required', 'string', 'max:255',
                Rule::unique('assessment_types', 'name')->ignore($this->route('assessment_type')),
            ],
            'description' => ['nullable', 'string'],
        ];
    }
}

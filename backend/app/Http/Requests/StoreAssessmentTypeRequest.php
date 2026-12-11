<?php

namespace App\Http\Requests;

use App\Models\AssessmentType;
use Illuminate\Foundation\Http\FormRequest;

class StoreAssessmentTypeRequest extends FormRequest
{
    /**
     * Seul l'administrateur crée un type d'évaluation (403 sinon).
     */
    public function authorize(): bool
    {
        return AssessmentType::canBeWrittenBy($this->user());
    }

    /**
     * Un nom unique (ex : "Devoir") et une description facultative.
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', 'unique:assessment_types,name'],
            'description' => ['nullable', 'string'],
        ];
    }
}

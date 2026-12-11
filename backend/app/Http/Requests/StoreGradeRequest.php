<?php

namespace App\Http\Requests;

use App\Models\Assessment;
use App\Models\Grade;
use App\Rules\ActiveEnrollment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGradeRequest extends FormRequest
{
    /**
     * Seuls ADMIN et TEACHER peuvent saisir une note (403 sinon, avant même la validation).
     */
    public function authorize(): bool
    {
        return Grade::canBeManagedBy($this->user());
    }

    /**
     * Règles de saisie d'une note.
     */
    public function rules(): array
    {
        // On charge l'évaluation pour connaître sa classe et sa note maximale.
        $assessment = Assessment::find($this->input('assessment_id'));

        return [
            'assessment_id' => ['required', 'integer', 'exists:assessments,id'],

            // L'élève doit être inscrit dans la classe de l'évaluation, avec une inscription
            // encore ACTIVE, et ne pas avoir déjà une note pour cette évaluation.
            'enrollment_id' => [
                'required',
                'integer',
                Rule::exists('enrollments', 'id')->where('class_id', $assessment?->class_id),
                new ActiveEnrollment(),
                Rule::unique('grades', 'enrollment_id')->where('assessment_id', $assessment?->id),
            ],

            'status' => ['required', Rule::in(Grade::STATUSES)],

            // Note obligatoire si GRADED, interdite sinon, entre 0 et la note maximale.
            'score' => [
                'required_if:status,'.Grade::STATUS_GRADED,
                'prohibited_unless:status,'.Grade::STATUS_GRADED,
                'nullable',
                'numeric',
                'min:0',
                'max:'.($assessment?->max_score ?? 0),
            ],

            'comments' => ['nullable', 'string'],
        ];
    }
}

<?php

namespace App\Http\Requests;

use App\Models\Grade;
use App\Rules\ActiveEnrollment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BulkStoreGradeRequest extends FormRequest
{
    /**
     * Seuls ADMIN et TEACHER peuvent saisir des notes en lot (403 sinon).
     */
    public function authorize(): bool
    {
        return Grade::canBeManagedBy($this->user());
    }

    /**
     * Règles de la saisie en lot : un tableau "grades", une ligne par élève.
     * L'évaluation vient de l'URL (route model binding).
     */
    public function rules(): array
    {
        $assessment = $this->route('assessment');

        return [
            'grades' => ['required', 'array', 'min:1'],

            // Chaque élève apparaît une seule fois dans le lot (distinct),
            // est inscrit dans la classe avec une inscription ACTIVE, et n'a pas encore de note.
            'grades.*.enrollment_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('enrollments', 'id')->where('class_id', $assessment->class_id),
                new ActiveEnrollment(),
                Rule::unique('grades', 'enrollment_id')->where('assessment_id', $assessment->id),
            ],

            'grades.*.status' => ['required', Rule::in(Grade::STATUSES)],

            'grades.*.score' => [
                'required_if:grades.*.status,'.Grade::STATUS_GRADED,
                'prohibited_unless:grades.*.status,'.Grade::STATUS_GRADED,
                'nullable',
                'numeric',
                'min:0',
                'max:'.$assessment->max_score,
            ],

            'grades.*.comments' => ['nullable', 'string'],
        ];
    }
}

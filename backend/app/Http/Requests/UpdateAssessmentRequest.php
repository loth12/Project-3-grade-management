<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAssessmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => 'sometimes|string|max:255',
            'assessment_type_id' => 'sometimes|exists:assessment_types,id',
            'class_subject_id' => 'sometimes|exists:class_subjects,id',
            'academic_period_id' => [
                'sometimes',
                'exists:academic_periods,id',
                function ($attribute, $value, $fail) {
                    // On ne vérifie que si on change la matière ou la période
                    $subjectId = $this->class_subject_id ?? $this->route('assessment')?->class_subject_id;
                    $subject = \App\Models\ClassSubject::find($subjectId);
                    $period = \App\Models\AcademicPeriod::find($value);
                    if ($subject && $period && $subject->schoolClass->academic_year_id !== $period->academic_year_id) {
                        $fail('La periode ne correspond pas a l\'annee scolaire de la classe.');
                    }
                },
            ],
            'grading_scale_id' => 'sometimes|exists:grading_scales,id',
            'max_score' => [
                'sometimes',
                'numeric',
                'gt:0',
                function ($attribute, $value, $fail) {
                    $scaleId = $this->grading_scale_id ?? $this->route('assessment')?->grading_scale_id;
                    $scale = \App\Models\GradingScale::find($scaleId);
                    if ($scale && $value > $scale->max_score) {
                        $fail('Le max_score ne peut pas depasser le maximum du bareme.');
                    }
                },
            ],
            'weight' => 'sometimes|numeric|gt:0|max:100',
            'assessment_date' => 'sometimes|date',
            'description' => 'nullable|string',
        ];
    }
}

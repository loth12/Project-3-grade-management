<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreAssessmentRequest extends FormRequest
{
    
    public function authorize(): bool
    {
        return true;
    }


    public function rules(): array
{
    return [
        'title' => 'required|string|max:255',
        'assessment_type_id' => 'required|exists:assessment_types,id',
        'class_subject_id' => 'required|exists:class_subjects,id',
        'academic_period_id' => [
            'required',
            'exists:academic_periods,id',
            function ($attribute, $value, $fail) {
                // On vérifie que la période appartient à la même année que la classe
                $subject = \App\Models\ClassSubject::find($this->class_subject_id);
                $period = \App\Models\AcademicPeriod::find($value);
                if ($subject && $period && $subject->schoolClass->academic_year_id !== $period->academic_year_id) {
                    $fail('La periode ne correspond pas a l\'annee scolaire de la classe.');
                }
            },
        ],
        'grading_scale_id' => 'required|exists:grading_scales,id',
        'max_score' => [
            'required',
            'numeric',
            'gt:0',
            function ($attribute, $value, $fail) {
                $scale = \App\Models\GradingScale::find($this->grading_scale_id);
                if ($scale && $value > $scale->max_score) {
                    $fail('Le max_score ne peut pas depasser le maximum du bareme.');
                }
            },
        ],
        'weight' => 'required|numeric|gt:0|max:100',
        'assessment_date' => 'required|date',
        'description' => 'nullable|string',
    ];
}
}

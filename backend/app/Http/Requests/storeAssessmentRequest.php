<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class storeAssessmentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }


    public function rules(): array
    {
        return [
            'title'=> 'required|string|max:255',
            'assessment_type_id' => 'required|exists:assessment_types,id',
            'class_subject_id' => 'required|exists:class_subjects,id','academic_period_id'=>
            'required|exists:academic_periods,id','grading_scale_id'=>'required|exists:grading_scales,id'
            ,'max_score'=> 'required|numeric|gt:0','weight'=> 'required|numeric|gt:0',
            'assessment_date'=>'required|date','description'=>'nullable|string'
        ];
    }
}

<?php

namespace App\Http\Requests;

use App\Models\Assessment;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreGradeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->role === User::ROLE_ADMIN;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            // The enrollment must belong to the selected class.
            'enrollment_id' => [
                'required',
                'integer',
                Rule::exists('enrollments', 'id')
                    ->where('class_id', $this->input('class_id')),
            ],

            // The assessment must belong to the selected class.
            // A student can have only one grade per assessment.
            'assessment_id' => [
                'required',
                'integer',
                Rule::exists('assessments', 'id')
                    ->where('class_id', $this->input('class_id')),
                Rule::unique('grades', 'assessment_id')
                    ->where('enrollment_id', $this->input('enrollment_id')),
            ],

            // The class must exist.
            'class_id' => [
                'required',
                'integer',
                'exists:classes,id',
            ],

            // A score is required for GRADED status
            // and prohibited for all other statuses.
            'score' => [
                Rule::requiredIf($this->input('status') === 'GRADED'),
                Rule::prohibitedIf($this->input('status') !== 'GRADED'),
                'nullable',
                'numeric',
                'min:0',
                'max:999.99',
            ],

            // Only the four supported statuses are accepted.
            'status' => [
                'required',
                'string',
                Rule::in(['GRADED', 'ABSENT', 'EXCUSED', 'EXEMPTED']),
            ],

            'comments' => ['nullable', 'string'],
        ];
    }

    /**
     * Perform additional validation after the regular rules.
     *
     * This ensures that a student's score does not exceed
     * the maximum score defined for the selected assessment.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {

                // No need to continue if the relevant fields are invalid.
                if (
                    $validator->errors()->has('assessment_id') ||
                    $validator->errors()->has('score') ||
                    $validator->errors()->has('status')
                ) {
                    return;
                }

                // Only graded assessments require score comparison.
                if ($this->input('status') !== 'GRADED') {
                    return;
                }

                // Retrieve the selected assessment.
                $assessment = Assessment::find($this->input('assessment_id'));

                // Compare the submitted score with the assessment's maximum.
                if ($assessment && $this->input('score') > $assessment->max_score) {
                    $validator->errors()->add(
                        'score',
                        "The score cannot exceed the assessment's maximum score of {$assessment->max_score}."
                    );
                }
            },
        ];
    }
}

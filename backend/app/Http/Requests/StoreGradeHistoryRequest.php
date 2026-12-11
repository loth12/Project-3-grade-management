<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreGradeHistoryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * Authorization will be handled through the application's
     * authentication and authorization mechanisms.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * These rules validate the historical values recorded whenever
     * a grade is modified.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // The grade whose modification is being recorded must exist.
            'grade_id' => [
                'required',
                'integer',
                'exists:grades,id',
            ],

            // The user responsible for the modification must exist.
            'changed_by' => [
                'required',
                'integer',
                'exists:users,id',
            ],

            // Previous score: nullable when the previous status
            // was ABSENT, EXCUSED or EXEMPTED.
            'old_score' => [
                'nullable',
                'numeric',
                'min:0',
                'max:999.99',
            ],

            // New score: nullable when the new status
            // is ABSENT, EXCUSED or EXEMPTED.
            'new_score' => [
                'nullable',
                'numeric',
                'min:0',
                'max:999.99',
            ],

            // Previous status must be one of the supported values.
            'old_status' => [
                'required',
                'string',
                Rule::in(['GRADED', 'ABSENT', 'EXCUSED', 'EXEMPTED']),
            ],

            // New status must be one of the supported values.
            'new_status' => [
                'required',
                'string',
                Rule::in(['GRADED', 'ABSENT', 'EXCUSED', 'EXEMPTED']),
            ],

            // A reason must be provided to explain the modification.
            'reason' => [
                'required',
                'string',
            ],
        ];
    }

    /**
     * Perform additional validation after the regular rules.
     *
     * This method ensures that historical scores are consistent
     * with their corresponding historical statuses.
     *
     * These checks mirror the database constraints.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {

                // Do not perform consistency checks when the
                // corresponding fields have already failed validation.
                if (
                    $validator->errors()->has('old_status') ||
                    $validator->errors()->has('old_score') ||
                    $validator->errors()->has('new_status') ||
                    $validator->errors()->has('new_score')
                ) {
                    return;
                }

                // Retrieve the submitted historical values.
                $oldStatus = $this->input('old_status');
                $newStatus = $this->input('new_status');

                $oldScore = $this->input('old_score');
                $newScore = $this->input('new_score');

                // A previous GRADED status requires a previous score.
                if ($oldStatus === 'GRADED' && $oldScore === null) {
                    $validator->errors()->add(
                        'old_score',
                        'A previous score is required when the previous status is GRADED.'
                    );
                }

                // Non-graded previous statuses must have no score.
                if (
                    in_array($oldStatus, ['ABSENT', 'EXCUSED', 'EXEMPTED'], true)
                    && $oldScore !== null
                ) {
                    $validator->errors()->add(
                        'old_score',
                        'The previous score must be null when the previous status is ABSENT, EXCUSED or EXEMPTED.'
                    );
                }

                // A new GRADED status requires a new score.
                if ($newStatus === 'GRADED' && $newScore === null) {
                    $validator->errors()->add(
                        'new_score',
                        'A new score is required when the new status is GRADED.'
                    );
                }

                // Non-graded new statuses must have no score.
                if (
                    in_array($newStatus, ['ABSENT', 'EXCUSED', 'EXEMPTED'], true)
                    && $newScore !== null
                ) {
                    $validator->errors()->add(
                        'new_score',
                        'The new score must be null when the new status is ABSENT, EXCUSED or EXEMPTED.'
                    );
                }
            },
        ];
    }
}

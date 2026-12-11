<?php

namespace App\Http\Requests;

use App\Models\Assessment;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateGradeRequest extends FormRequest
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
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Retrieve the existing grade from the route.
        $grade = $this->route('grade');

        $status = $this->input('status', $grade->status);

        // Determine whether the existing or submitted score is available.
        $effectiveScore = $this->input('score', $grade->score);

        return [
            // Academic ownership is immutable through grade updates.
            'enrollment_id' => ['missing'],
            'assessment_id' => ['missing'],
            'class_id' => ['missing'],

            // A score is required when the effective status is GRADED
            // and neither the request nor the existing grade has a score.
            'score' => [
                'sometimes',
                Rule::requiredIf(
                    $status === 'GRADED' && $effectiveScore === null
                ),
                Rule::prohibitedIf($status !== 'GRADED'),
                'nullable',
                'numeric',
                'min:0',
                'max:999.99',
            ],

            // Only the four supported statuses are accepted.
            'status' => [
                'sometimes',
                'required',
                'string',
                Rule::in(['GRADED', 'ABSENT', 'EXCUSED', 'EXEMPTED']),
            ],

            'comments' => [
                'sometimes',
                'nullable',
                'string',
            ],

           'reason' => ['sometimes', 'nullable', 'string', 'min:3'],
        ];
    }

    /**
     * Perform additional validation after the regular rules.
     *
     * Ensure the submitted or existing score does not exceed
     * the maximum score of the effective assessment.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {

                // Retrieve the existing grade.
                $grade = $this->route('grade');

                $oldScore = $grade->score === null
                    ? null
                    : (float) $grade->score;

                $newScore = $this->input('score', $oldScore);

                $newScore = $newScore === null
                    ? null
                    : (float) $newScore;

                $oldStatus = $grade->status;
                $newStatus = $this->input('status', $oldStatus);

                $gradeValuesChanged =
                    $oldScore !== $newScore ||
                    $oldStatus !== $newStatus;

                $reason = trim((string) $this->input('reason', ''));

                if ($gradeValuesChanged && mb_strlen($reason) < 3) {
                    $validator->errors()->add(
                        'reason',
                        'A reason of at least 3 characters is required when changing the score or status.'
                    );
                }

                // Determine the effective values.
                $status = $this->input('status', $grade->status);
                $score = $this->input('score', $grade->score);

                // Skip further checks if relevant validation has failed.
                if (
                    $validator->errors()->has('score') ||
                    $validator->errors()->has('status')
                ) {
                    return;
                }

                // Only graded records require a score comparison.
                if ($status !== 'GRADED' || $score === null) {
                    return;
                }

                // Retrieve the assessment associated with this grade.
                $assessment = Assessment::find($grade->assessment_id);

                // Reject scores exceeding the assessment's maximum.
                if ($assessment && $score > $assessment->max_score) {
                    $validator->errors()->add(
                        'score',
                        "The score cannot exceed the assessment's maximum score of {$assessment->max_score}."
                    );
                }
            },
        ];
    }
}

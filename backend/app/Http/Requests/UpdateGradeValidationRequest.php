<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGradeValidationRequest extends FormRequest
{
    /**
     * Determine whether the authenticated user can review
     * a grade validation submission.
     *
     * More specific authorization will be handled through
     * policies or permissions.
     */
    public function authorize(): bool
    {
        return $this->user()?->role === User::ROLE_ADMIN;
    }

    /**
     * Get the validation rules for reviewing a submission.
     *
     * Only PENDING submissions can be reviewed.
     * The administrator can either approve or reject them.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Retrieve the GradeValidation model from the route.
        $gradeValidation = $this->route('grade_validation');

        return [

            // The administrator must choose the review decision.
            // PENDING is excluded because it is the initial status.
            'status' => [
                'required',
                'string',
                Rule::in(['APPROVED', 'REJECTED']),
            ],

            // Optional comments explaining the review decision.
            'comments' => [
                'sometimes',
                'nullable',
                'string',
            ],
        ];
    }

    /**
     * Perform additional validation after the regular rules.
     *
     * Ensure that the submission is still pending and that
     * the administrator is not reviewing their own submission.
     */
    public function after(): array
    {
        return [
            function ($validator) {

                $gradeValidation = $this->route('grade_validation');

                // Prevent reviewing an already processed submission.
                if ($gradeValidation->status !== 'PENDING') {
                    $validator->errors()->add(
                        'status',
                        'Only pending grade submissions can be reviewed.'
                    );

                    return;
                }

                // Prevent the original submitter from validating
                // their own submission.
                if (
                    $gradeValidation->submitted_by ===
                    $this->user()->id
                ) {
                    $validator->errors()->add(
                        'status',
                        'You cannot review your own grade submission.'
                    );
                }
            },
        ];
    }
}

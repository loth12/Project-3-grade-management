<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStudentGuardianRequest extends FormRequest
{
    /**
     * Determine whether the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * Only the fields provided in the request will be validated.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        // Retrieve the student-guardian association being updated.
        $studentGuardian = $this->route('student_guardian');

        // Use the submitted student ID if provided;
        // otherwise, retain the student ID from the existing association.
        // This ensures the uniqueness check uses the correct student.
        $studentId = $this->input(
            'student_id',
            $studentGuardian->student_id
        );

        return [
            // Validate the student only when the field is provided.
            // The selected student must exist in the students table.
            'student_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:students,id',
            ],

            // Validate the guardian only when the field is provided.
            // A guardian cannot be associated with the same student more than once.
            // Ignore the current association when checking uniqueness.
            'guardian_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:guardians,id',
                Rule::unique('student_guardians', 'guardian_id')
                    ->where('student_id', $studentId)
                    ->ignore($studentGuardian),
            ],

            // The relationship must be one of the values
            // permitted by the database constraint.
            'relationship' => [
                'sometimes',
                'required',
                'string',
                Rule::in([
                    'FATHER',
                    'MOTHER',
                    'AUNT',
                    'UNCLE',
                    'BROTHER',
                    'SISTER',
                    'GRANDFATHER',
                    'GRANDMOTHER',
                    'GREAT_GRANDFATHER',
                    'GREAT_GRANDMOTHER',
                    'LEGAL_GUARDIAN',
                    'OTHER',
                ]),
            ],

            // Indicates whether this guardian is the student's primary contact.
            // Only strict boolean values (true or false) are accepted.
            'is_primary_contact' => [
                'sometimes',
                'required',
                'boolean:strict',
            ],
        ];
    }
}

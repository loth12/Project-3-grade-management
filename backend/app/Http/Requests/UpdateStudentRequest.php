<?php
namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStudentRequest extends FormRequest
{
    /**
     * Determine whether the request is authorized.
     * Access protection is handled by auth:sanctum middleware.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Define the validation rules for updating a student.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Get the ID of the student being updated.
        $studentId = $this->route('student')->id;

        return [
            // Optional user account; it must exist and belong to no other student.
            'user_id' => [
                'nullable',
                'integer',
                'exists:users,id',
                Rule::unique('students', 'user_id')->ignore($studentId),
            ],

            // Student's first and last names.
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],

            // Date of birth must be before today.
            'date_of_birth' => ['required', 'date', 'before:today'],

            // Gender must match the database constraint.
            'gender' => ['required', 'in:Male,Female'],

            // Place of birth and residential address.
            'place_of_birth' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string'],

            // Phone number is optional.
            'phone_number' => ['nullable', 'string', 'max:20'],
        ];
    }
}

<?php
namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreStudentRequest extends FormRequest
{
    /**
     * Determine whether the request is authorized.
     *
     * Actual access protection is handled by the auth:sanctum middleware.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Define the validation rules for creating a student.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Optional login account: must exist and cannot belong to another student.
            'user_id' => [
                'nullable',
                'integer',
                'exists:users,id',
                'unique:students,user_id',
            ],

            // Student's first and last names are required.
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],

            // Date of birth is required and cannot be in the future.
            'date_of_birth' => ['required', 'date', 'before:today'],

            // Gender must match the values permitted by the database constraint.
            'gender' => ['required', 'in:Male,Female'],

            // Place of birth and residential address are required.
            'place_of_birth' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string'],

            // Phone number is optional, with a maximum of 20 characters.
            'phone_number' => ['nullable', 'string', 'max:20'],
        ];
    }
}

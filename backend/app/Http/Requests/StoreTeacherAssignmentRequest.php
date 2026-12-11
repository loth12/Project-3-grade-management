<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTeacherAssignmentRequest extends FormRequest
{
    /**
     * Determine whether the authenticated user can create
     * a teacher assignment.
     *
     * More specific authorization will be handled through
     * policies or permissions.
     */
    public function authorize(): bool
    {
        return $this->user()?->role === 'ADMIN';
    }

    /**
     * Get the validation rules for creating a teacher assignment.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [

            // Teacher who will be assigned to the class-subject combination.
            'teacher_id' => [
                'required',
                'integer',
                'exists:teachers,id',
            ],

            // Class-subject combination assigned to the teacher.
            'class_subject_id' => [
                'required',
                'integer',
                'exists:class_subjects,id',

                // Prevent assigning the same teacher to the same
                // class-subject combination more than once.
                Rule::unique('teacher_assignments', 'class_subject_id')
                    ->where('teacher_id', $this->input('teacher_id')),
            ],

        ];
    }
}


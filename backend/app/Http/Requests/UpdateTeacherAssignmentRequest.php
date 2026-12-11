<?php

namespace App\Http\Requests;

use App\Models\TeacherAssignment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateTeacherAssignmentRequest extends FormRequest
{
    /**
     * Determine whether the authenticated user can update
     * a teacher assignment.
     */
    public function authorize(): bool
    {
        return $this->user()?->role === 'ADMIN';
    }

    /**
     * Get the validation rules for updating a teacher assignment.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'teacher_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:teachers,id',
            ],

            'class_subject_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:class_subjects,id',
            ],
        ];
    }

    /**
     * Validate the effective teacher and class-subject combination.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                /** @var TeacherAssignment $teacherAssignment */
                $teacherAssignment = $this->route('teacher_assignment');

                $teacherId = $this->input(
                    'teacher_id',
                    $teacherAssignment->teacher_id
                );

                $classSubjectId = $this->input(
                    'class_subject_id',
                    $teacherAssignment->class_subject_id
                );

                $duplicateExists = TeacherAssignment::query()
                    ->where('teacher_id', $teacherId)
                    ->where('class_subject_id', $classSubjectId)
                    ->where('id', '!=', $teacherAssignment->id)
                    ->exists();

                if ($duplicateExists) {
                    $validator->errors()->add(
                        'class_subject_id',
                        'This teacher is already assigned to the selected class-subject combination.'
                    );
                }
            },
        ];
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use Illuminate\Validation\Validator;

class StoreDeliberationResultRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if ($user?->role === User::ROLE_ADMIN) {
            return true;
        }

        $teacher = $user?->role === User::ROLE_TEACHER ? $user->teacher : null;

        return $user?->role === User::ROLE_TEACHER
            && $teacher !== null
            && $teacher->is_active === true;
    }

    public function rules(): array
    {
        $isTeacher = $this->user()?->role === 'TEACHER';

        return [
            'deliberation_id' => [
                'required',
                'integer',
                'exists:deliberations,id',
            ],

            'enrollment_id' => [
                'required',
                'integer',
                'exists:enrollments,id',
            ],

            'class_subject_id' => $isTeacher
                ? ['required', 'integer', 'exists:class_subjects,id']
                : ['prohibited'],

            'average' => ['prohibited'],
            'decision' => ['prohibited'],

            'comments' => ['nullable', 'string'],

            'submitted_by' => ['prohibited'],
            'status' => ['prohibited'],
            'validated_by' => ['prohibited'],
            'validated_at' => ['prohibited'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (
                    $validator->errors()->has('deliberation_id') ||
                    $validator->errors()->has('enrollment_id') ||
                    $validator->errors()->has('class_subject_id')
                ) {
                    return;
                }

                $user = $this->user();

                $deliberation = DB::table('deliberations')
                    ->where('id', $this->input('deliberation_id'))
                    ->first();

                $enrollment = DB::table('enrollments')
                    ->where('id', $this->input('enrollment_id'))
                    ->first();

                if (!$deliberation || !$enrollment) {
                    return;
                }

                if ((int) $enrollment->class_id !== (int) $deliberation->class_id) {
                    $validator->errors()->add(
                        'enrollment_id',
                        'The selected enrollment does not belong to the deliberation class.'
                    );

                    return;
                }

                // Administrators create official results.
                if ($user->role === 'ADMIN') {
                    $alreadyExists = DB::table('deliberation_results')
                        ->where('deliberation_id', $deliberation->id)
                        ->where('enrollment_id', $enrollment->id)
                        ->where('status', 'APPROVED')
                        ->whereNull('submitted_by')
                        ->exists();

                    if ($alreadyExists) {
                        $validator->errors()->add(
                            'enrollment_id',
                            'An official result already exists for this student in this deliberation.'
                        );
                    }

                    return;
                }

                $teacher = $user->teacher;
                if (!$teacher) {
                    $validator->errors()->add(
                        'class_subject_id',
                        'Your account is not linked to a teacher profile.'
                    );

                    return;
                }

                $teacherId = $teacher->id;

                $classSubjectId = $this->input('class_subject_id');

                // Ensure the subject belongs to the deliberation class.
                $subjectBelongsToClass = DB::table('class_subjects')
                    ->where('id', $classSubjectId)
                    ->where('class_id', $deliberation->class_id)
                    ->exists();

                if (!$subjectBelongsToClass) {
                    $validator->errors()->add(
                        'class_subject_id',
                        'The selected subject is not assigned to the deliberation class.'
                    );

                    return;
                }

                // Ensure the teacher is assigned to this subject.
                $isAssigned = DB::table('teacher_assignments')
                    ->where('teacher_id', $teacherId)
                    ->where('class_subject_id', $classSubjectId)
                    ->exists();

                if (!$isAssigned) {
                    $validator->errors()->add(
                        'class_subject_id',
                        'You are not assigned to teach this subject in this class.'
                    );

                    return;
                }

                // Prevent duplicate submissions by the same teacher.
                $alreadySubmitted = DB::table('deliberation_results')
                    ->where('deliberation_id', $deliberation->id)
                    ->where('enrollment_id', $enrollment->id)
                    ->where('class_subject_id', $classSubjectId)
                    ->where('submitted_by', $user->id)
                    ->exists();

                if ($alreadySubmitted) {
                    $validator->errors()->add(
                        'class_subject_id',
                        'You have already submitted a proposal for this student and subject.'
                    );
                }
            },
        ];
    }
}

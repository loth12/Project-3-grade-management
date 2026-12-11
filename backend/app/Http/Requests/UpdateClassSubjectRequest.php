<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateClassSubjectRequest extends FormRequest
{
    /**
     * Determine whether the authenticated user can update
     * a class-subject association.
     */
    public function authorize(): bool
    {
        return $this->user()?->role === 'ADMIN';
    }

    /**
     * Get the validation rules for updating a class-subject association.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $classSubject = $this->route('class_subject');

        return [
            'class_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:classes,id',
            ],

            'subject_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:subjects,id',
            ],

            'coefficient' => [
                'sometimes',
                'required',
                'integer',
                'min:1',
            ],
        ];
    }

    /**
     * Validate the effective class-subject combination,
     * even when only class_id or subject_id is submitted.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $classSubject = $this->route('class_subject');

                $classId = $this->input(
                    'class_id',
                    $classSubject->class_id
                );

                $subjectId = $this->input(
                    'subject_id',
                    $classSubject->subject_id
                );

                $duplicateExists = \App\Models\ClassSubject::query()
                    ->where('class_id', $classId)
                    ->where('subject_id', $subjectId)
                    ->where('id', '!=', $classSubject->id)
                    ->exists();

                if ($duplicateExists) {
                    $validator->errors()->add(
                        'subject_id',
                        'This subject is already assigned to the selected class.'
                    );
                }
            },
        ];
    }
}

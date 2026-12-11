<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClassSubjectRequest extends FormRequest
{
    /**
     * Determine whether the authenticated user can create
     * a class-subject association.
     *
     * More specific authorization will be handled through
     * policies or permissions.
     */
    public function authorize(): bool
    {
        return $this->user()?->role === 'ADMIN';
    }

    /**
     * Get the validation rules for creating a class-subject association.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [

            // School class to which the subject will be assigned.
            'class_id' => [
                'required',
                'integer',
                'exists:classes,id',
            ],

            // Subject to be associated with the selected class.
            'subject_id' => [
                'required',
                'integer',
                'exists:subjects,id',

                // Prevent assigning the same subject to the same class twice.
                Rule::unique('class_subjects', 'subject_id')
                    ->where('class_id', $this->input('class_id')),
            ],

            // Positive whole-number weighting factor for the subject.
            'coefficient' => [
                'required',
                'integer',
                'min:1',
            ],

        ];
    }
}

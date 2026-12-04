<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\Specialization;
use App\Models\SchoolClass;

class UpdateSchoolClassRequest extends FormRequest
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
     */
    public function rules(): array
    {
        return [
            // Every class must belong to an existing education level.
            'education_level_id' => [
                'required',
                'integer',
                'exists:education_levels,id',
            ],

            // An education program is optional.
            'education_program_id' => [
                'nullable',
                'integer',
                'exists:education_programs,id',
            ],

            // A specialization is optional but must belong to the selected program.
            'specialization_id' => [
                'nullable',
                'integer',
                'exists:specializations,id',
            ],

            // Every class must belong to an existing academic year.
            'academic_year_id' => [
                'required',
                'integer',
                'exists:academic_years,id',
            ],

            // Optional section identifier (A, B, C, etc.).
            'section' => [
                'nullable',
                'string',
                'max:255',
            ],
        ];
    }

    /**
     * Perform additional validation after the standard rules have been checked.
     */
    public function after(): array
    {
        return [
            function ($validator) {

                // Stop custom validation if any configuration field
                // has already failed its basic validation.
                if (
                    $validator->errors()->has('education_level_id') ||
                    $validator->errors()->has('education_program_id') ||
                    $validator->errors()->has('specialization_id') ||
                    $validator->errors()->has('academic_year_id') ||
                    $validator->errors()->has('section')
                ) {
                    return;
                }

                // Retrieve the class currently being updated.
                $schoolClass = $this->route('school_class');

                // Ensure the current class is available.
                if (!$schoolClass instanceof SchoolClass) {
                    return;
                }

                // Retrieve the submitted class configuration.
                $educationLevelId = $this->input('education_level_id');
                $educationProgramId = $this->input('education_program_id');
                $specializationId = $this->input('specialization_id');
                $academicYearId = $this->input('academic_year_id');
                $section = $this->input('section');

                // A specialization cannot be assigned without an education program.
                if ($specializationId && !$educationProgramId) {
                    $validator->errors()->add(
                        'specialization_id',
                        'A specialization requires an education program.'
                    );

                    return;
                }

                // Verify that the selected specialization belongs to the selected program.
                if ($specializationId && $educationProgramId) {

                    $found = Specialization::where('id', $specializationId)
                        ->where('education_program_id', $educationProgramId)
                        ->exists();

                    if (!$found) {
                        $validator->errors()->add(
                            'specialization_id',
                            'The selected specialization does not belong to the selected education program.'
                        );

                        return;
                    }
                }

                // Search for another class with the same configuration.
                // Exclude the current class to prevent it from matching itself.
                $duplicateQuery = SchoolClass::where('id', '!=', $schoolClass->id)
                    ->where('education_level_id', $educationLevelId)
                    ->where('academic_year_id', $academicYearId);

                // Match the education program, including NULL when none is selected.
                if ($educationProgramId) {
                    $duplicateQuery->where(
                        'education_program_id',
                        $educationProgramId
                    );
                } else {
                    $duplicateQuery->whereNull('education_program_id');
                }

                // Match the specialization, including NULL when none is selected.
                if ($specializationId) {
                    $duplicateQuery->where(
                        'specialization_id',
                        $specializationId
                    );
                } else {
                    $duplicateQuery->whereNull('specialization_id');
                }

                // Match the section, including NULL when none is provided.
                if ($section) {
                    $duplicateQuery->where('section', $section);
                } else {
                    $duplicateQuery->whereNull('section');
                }

                // Reject the update if another class has the same configuration.
                if ($duplicateQuery->exists()) {
                    $validator->errors()->add(
                        'section',
                        'A class with this configuration already exists for the selected academic year.'
                    );
                }
            },
        ];
    }
}

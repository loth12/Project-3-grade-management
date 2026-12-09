<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\Specialization;
use App\Models\SchoolClass;

class StoreSchoolClassRequest extends FormRequest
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
            // Every class must belong to an education level.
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

            // Every class must belong to an academic year.
            'academic_year_id' => [
                'required',
                'integer',
                'exists:academic_years,id',
            ],

            // Section distinguishes parallel classes (A, B, C, etc.).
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

                // Stop custom validation if any required configuration field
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

                // Start checking whether an identical class configuration already exists.
                // Education level and academic year are always required.
                $duplicateQuery = SchoolClass::where(
                    'education_level_id',
                    $educationLevelId
                )->where(
                    'academic_year_id',
                    $academicYearId
                );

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

                // Match the section, including NULL when no section is provided.
                if ($section) {
                    $duplicateQuery->where('section', $section);
                } else {
                    $duplicateQuery->whereNull('section');
                }

                // Reject the request if an identical configuration already exists.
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

<?php

namespace App\Http\Requests;

use App\Models\SchoolClass;
use App\Models\Specialization;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSchoolClassRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->role === 'ADMIN';
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'education_level_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:education_levels,id',
            ],

            'education_program_id' => [
                'sometimes',
                'nullable',
                'integer',
                'exists:education_programs,id',
            ],

            'specialization_id' => [
                'sometimes',
                'nullable',
                'integer',
                'exists:specializations,id',
            ],

            'academic_year_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:academic_years,id',
            ],

            'section' => [
                'sometimes',
                'nullable',
                'string',
                'max:255',
            ],
        ];
    }

    /**
     * Perform additional validation after the standard rules.
     */
    public function after(): array
    {
        return [
            function ($validator) {

                // Retrieve the class being updated.
                $schoolClass = $this->route('school_class');

                if (!$schoolClass instanceof SchoolClass) {
                    return;
                }

                // Skip custom validation if submitted fields have errors.
                if ($validator->errors()->any()) {
                    return;
                }

                // Use submitted values or fall back to existing values.
                $educationLevelId = $this->input(
                    'education_level_id',
                    $schoolClass->education_level_id
                );

                $educationProgramId = $this->input(
                    'education_program_id',
                    $schoolClass->education_program_id
                );

                $specializationId = $this->input(
                    'specialization_id',
                    $schoolClass->specialization_id
                );

                $academicYearId = $this->input(
                    'academic_year_id',
                    $schoolClass->academic_year_id
                );

                $section = $this->input(
                    'section',
                    $schoolClass->section
                );

                // A specialization requires an education program.
                if ($specializationId !== null && $educationProgramId === null) {
                    $validator->errors()->add(
                        'specialization_id',
                        'A specialization requires an education program.'
                    );

                    return;
                }

                // Ensure the specialization belongs to the selected program.
                if ($specializationId !== null) {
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
                $duplicateQuery = SchoolClass::where(
                    'id',
                    '!=',
                    $schoolClass->id
                )->where(
                    'education_level_id',
                    $educationLevelId
                )->where(
                    'academic_year_id',
                    $academicYearId
                );

                if ($educationProgramId !== null) {
                    $duplicateQuery->where(
                        'education_program_id',
                        $educationProgramId
                    );
                } else {
                    $duplicateQuery->whereNull('education_program_id');
                }

                if ($specializationId !== null) {
                    $duplicateQuery->where(
                        'specialization_id',
                        $specializationId
                    );
                } else {
                    $duplicateQuery->whereNull('specialization_id');
                }

                if ($section !== null) {
                    $duplicateQuery->where('section', $section);
                } else {
                    $duplicateQuery->whereNull('section');
                }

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

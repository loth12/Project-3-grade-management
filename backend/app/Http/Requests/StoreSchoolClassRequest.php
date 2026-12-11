<?php

namespace App\Http\Requests;

use App\Models\SchoolClass;
use App\Models\Specialization;
use Illuminate\Foundation\Http\FormRequest;

class StoreSchoolClassRequest extends FormRequest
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

            // A specialization is optional but must exist.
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
     * Perform additional validation after the standard rules.
     */
    public function after(): array
    {
        return [
            function ($validator) {

                // Skip custom validation if basic validation has failed.
                if ($validator->errors()->any()) {
                    return;
                }

                $educationLevelId = $this->input('education_level_id');
                $educationProgramId = $this->input('education_program_id');
                $specializationId = $this->input('specialization_id');
                $academicYearId = $this->input('academic_year_id');
                $section = $this->input('section');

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

                // Check for an existing identical class configuration.
                $duplicateQuery = SchoolClass::where(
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

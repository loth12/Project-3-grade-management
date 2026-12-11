<?php

namespace App\Http\Requests;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use App\Models\User;

class UpdateDeliberationRequest extends FormRequest
{
    /**
     * Determine whether the authenticated user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->role === User::ROLE_ADMIN;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'academic_period_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:academic_periods,id',
            ],

            'class_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:classes,id',
            ],

            // The administrator who created the deliberation remains its conductor.
            'conducted_by' => [
                'prohibited',
            ],

            'deliberation_date' => [
                'sometimes',
                'required',
                'date',
            ],

            'status' => [
                'sometimes',
                'required',
                'string',
                Rule::in(['DRAFT', 'COMPLETED']),
            ],

            'comments' => [
                'sometimes',
                'nullable',
                'string',
            ],
        ];
    }

    /**
     * Validate the effective class, academic period and deliberation date.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $deliberation = $this->route('deliberation');

                if (!$deliberation instanceof \App\Models\Deliberation) {
                    return;
                }

                if (
                    $validator->errors()->has('academic_period_id')
                    || $validator->errors()->has('class_id')
                    || $validator->errors()->has('deliberation_date')
                ) {
                    return;
                }

                // Use submitted values when present; otherwise retain existing values.
                $periodId = $this->input(
                    'academic_period_id',
                    $deliberation->academic_period_id
                );

                $classId = $this->input(
                    'class_id',
                    $deliberation->class_id
                );

                $dateValue = $this->input(
                    'deliberation_date',
                    $deliberation->deliberation_date->toDateString()
                );

                // Prevent duplicate deliberations for the same class and period.
                $duplicate = DB::table('deliberations')
                    ->where('academic_period_id', $periodId)
                    ->where('class_id', $classId)
                    ->where('id', '!=', $deliberation->id)
                    ->exists();

                if ($duplicate) {
                    $validator->errors()->add(
                        'class_id',
                        'This class already has a deliberation for the selected academic period.'
                    );

                    return;
                }

                $period = DB::table('academic_periods')
                    ->where('id', $periodId)
                    ->first();

                $schoolClass = DB::table('classes')
                    ->where('id', $classId)
                    ->first();

                if (!$period || !$schoolClass) {
                    return;
                }

                // The class and academic period must belong to the same academic year.
                if ($period->academic_year_id != $schoolClass->academic_year_id) {
                    $validator->errors()->add(
                        'academic_period_id',
                        'The academic period must belong to the selected class academic year.'
                    );

                    return;
                }

                // The deliberation date must fall within the academic period.
                $date = Carbon::parse($dateValue);

                if (
                    $date->lt(Carbon::parse($period->start_date))
                    || $date->gt(Carbon::parse($period->end_date))
                ) {
                    $validator->errors()->add(
                        'deliberation_date',
                        'The deliberation date must fall within the selected academic period.'
                    );
                }
            },
        ];
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Carbon\Carbon;
use App\Models\User;

class StoreDeliberationRequest extends FormRequest
{
    /**
     * Determine whether the user is authorized to make this request.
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
                'required',
                'integer',
                'exists:academic_periods,id',
            ],

            'class_id' => [
                'required',
                'integer',
                'exists:classes,id',
                Rule::unique('deliberations', 'class_id')
                    ->where('academic_period_id', $this->input('academic_period_id')),
            ],

            // The authenticated administrator is assigned automatically.
            'conducted_by' => [
                'prohibited',
            ],

            'deliberation_date' => [
                'required',
                'date',
            ],

            'status' => [
                'required',
                'string',
                Rule::in(['DRAFT']),
            ],

            'comments' => [
                'nullable',
                'string',
            ],
        ];
    }

    /**
     * Validate the academic period, class and deliberation date together.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (
                    $validator->errors()->has('academic_period_id')
                    || $validator->errors()->has('class_id')
                    || $validator->errors()->has('deliberation_date')
                ) {
                    return;
                }

                $period = DB::table('academic_periods')
                    ->where('id', $this->input('academic_period_id'))
                    ->first();

                $schoolClass = DB::table('classes')
                    ->where('id', $this->input('class_id'))
                    ->first();

                if (!$period || !$schoolClass) {
                    return;
                }

                if ($period->academic_year_id != $schoolClass->academic_year_id) {
                    $validator->errors()->add(
                        'academic_period_id',
                        'The academic period must belong to the selected class academic year.'
                    );

                    return;
                }

                $date = Carbon::parse($this->input('deliberation_date'));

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

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreReportCardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'ADMIN';
    }

    public function rules(): array
    {
        return [
            'enrollment_id' => [
                'required',
                'integer',
                'exists:enrollments,id',
            ],

            'academic_period_id' => [
                'required',
                'integer',
                'exists:academic_periods,id',
            ],

            // All calculated and publication fields are backend-controlled.
            'published_by' => ['prohibited'],
            'published_at' => ['prohibited'],
            'status' => ['prohibited'],
            'overall_average' => ['prohibited'],
            'class_rank' => ['prohibited'],
        ];
    }
}

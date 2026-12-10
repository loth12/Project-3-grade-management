<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateReportCardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'ADMIN';
    }

    public function rules(): array
    {
        return [
            'enrollment_id' => ['prohibited'],
            'academic_period_id' => ['prohibited'],
            'published_by' => ['prohibited'],
            'published_at' => ['prohibited'],
            'status' => ['prohibited'],
            'overall_average' => ['prohibited'],
            'class_rank' => ['prohibited'],
        ];
    }
}

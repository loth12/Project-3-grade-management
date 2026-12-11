<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreAcademicYearRequest extends FormRequest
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
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */

    public function rules(): array
    {
        return [
            // Academic year name must be unique.
            'name' => [
                'required',
                'string',
                'max:255',
                'unique:academic_years,name',
            ],

            // Both dates are required, and the end date must follow the start date.
            'start_date' => [
                'required',
                'date',
            ],

            'end_date' => [
                'required',
                'date',
                'after:start_date',
            ],

            // Optional: defaults to true in the database when omitted.
            'is_active' => [
                'sometimes',
                'boolean',
            ],
        ];
    }
}

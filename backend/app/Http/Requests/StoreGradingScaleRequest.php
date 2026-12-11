<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreGradingScaleRequest extends FormRequest
{
    /**
     * Determine whether the authenticated user can create
     * a grading scale.
     *
     * More specific authorization will be handled through
     * policies or permissions.
     */
    public function authorize(): bool
    {
        return $this->user()?->role === 'ADMIN';
    }

    /**
     * Get the validation rules for creating a grading scale.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [

            // Unique name identifying the grading scale.
            'name' => [
                'required',
                'string',
                'max:255',
                'unique:grading_scales,name',
            ],

            // Minimum score allowed by this grading scale.
            'minimum_score' => [
                'required',
                'numeric',
                'min:0',
                'max:999.99',
                'decimal:0,2',
            ],

            // Maximum score must be greater than minimum_score.
            'maximum_score' => [
                'required',
                'numeric',
                'gt:minimum_score',
                'max:999.99',
                'decimal:0,2',
            ],

        ];
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEducationLevelRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Allow the request. Authorization policies can be implemented later.
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // The education level must have a name.
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            // The education level must have a unique code.
            'code' => [
                'required',
                'string',
                'max:255',
                Rule::unique('education_levels', 'code'),
            ],

            // The description is optional and can be null.
            'description' => [
                'nullable',
                'string',
            ],

            // The display order is optional. If provided, it must be a non-negative integer.
            'display_order' => [
                'sometimes',
                'integer',
                'min:0',
            ],
        ];
    }
}
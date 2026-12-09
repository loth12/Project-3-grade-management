<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEducationLevelRequest extends FormRequest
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
        // Retrieve the current education level from the route.
        // This allows us to exclude its existing code during uniqueness validation.
        $educationLevel = $this->route('education_level');

        return [
            // The name is optional, but must be valid if provided.
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],

            // The code is optional, but must be unique among other education levels if provided.
            'code' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('education_levels', 'code')->ignore($educationLevel),
            ],

            // The description is optional and can explicitly be set to null.
            'description' => [
                'sometimes',
                'nullable',
                'string',
            ],

            // The display order can be modified, but must remain a non-negative integer.
            'display_order' => [
                'sometimes',
                'integer',
                'min:0',
            ],
        ];
    }
}

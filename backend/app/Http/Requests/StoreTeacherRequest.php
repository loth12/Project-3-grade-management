<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTeacherRequest extends FormRequest
{
    /**
     * Determine whether the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            // Optional authentication account. The column is unique, so a
            // user account can be linked to at most one teacher.
            'user_id' => [
                'nullable',
                'integer',
                'exists:users,id',
                'unique:teachers,user_id',
            ],

            // Personal information
            'first_name' => [
                'required',
                'string',
                'max:255',
            ],

            'last_name' => [
                'required',
                'string',
                'max:255',
            ],

            // Phone numbers keep leading zeros and country codes, so they
            // are stored as strings. They are not unique.
            'phone_number' => [
                'required',
                'string',
                'max:20',
            ],

            'email' => [
                'nullable',
                'email',
                'max:255',
            ],

            'address' => [
                'nullable',
                'string',
            ],

            'specialization' => [
                'nullable',
                'string',
                'max:255',
            ],

            // Employment information
            'hire_date' => [
                'nullable',
                'date',
            ],

            // Defaults to true in the database when omitted.
            'is_active' => [
                'sometimes',
                'boolean',
            ],
        ];
    }
}

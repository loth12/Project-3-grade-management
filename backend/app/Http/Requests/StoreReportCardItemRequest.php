<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReportCardItemRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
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
            // The report card must exist.
            'report_card_id' => [
                'required',
                'integer',
                'exists:report_cards,id',
            ],

            // The subject must exist and appear only once per report card.
            'subject_id' => [
                'required',
                'integer',
                'exists:subjects,id',
                Rule::unique('report_card_items', 'subject_id')
                    ->where('report_card_id', $this->input('report_card_id')),
            ],

            // Store the historical subject name.
            'subject_name' => [
                'required',
                'string',
                'max:255',
            ],

            // The coefficient must be a positive integer.
            'coefficient' => [
                'required',
                'integer',
                'min:1',
            ],

            // The average must be between 0 and 999.99.
            'average' => [
                'required',
                'numeric',
                'between:0,999.99',
            ],

            // The teacher's comment is optional.
            'teacher_comment' => [
                'nullable',
                'string',
            ],
        ];
    }

}

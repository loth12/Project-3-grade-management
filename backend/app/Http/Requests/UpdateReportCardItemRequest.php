<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateReportCardItemRequest extends FormRequest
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
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Retrieve the report card item being updated.
        $reportCardItem = $this->route('report_card_item');

        // Use the submitted report card ID when provided.
        // Otherwise, retain the report card currently associated with this item.
        // This ensures that the uniqueness check uses the correct report card.
        $reportCardId = $this->input(
            'report_card_id',
            $reportCardItem->report_card_id
        );

        return [
            // The report card must exist.
            'report_card_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:report_cards,id',
            ],

            // The subject must exist and appear only once per report card.
            // Ignore the current report card item when checking uniqueness.
            'subject_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:subjects,id',
                Rule::unique('report_card_items', 'subject_id')
                    ->where('report_card_id', $reportCardId)
                    ->ignore($reportCardItem),
            ],

            // Preserve the historical subject name.
            'subject_name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],

            // The coefficient must be a positive integer.
            'coefficient' => [
                'sometimes',
                'required',
                'integer',
                'min:1',
            ],

            // The average must be between 0 and 999.99.
            'average' => [
                'sometimes',
                'required',
                'numeric',
                'between:0,999.99',
            ],

            // The teacher's comment is optional.
            'teacher_comment' => [
                'sometimes',
                'nullable',
                'string',
            ],
        ];
    }
}

<?php

namespace App\Http\Requests;

use App\Models\GradeValidation;
use Illuminate\Foundation\Http\FormRequest;

class ApproveGradeValidationRequest extends FormRequest
{
    /**
     * Seul un validateur (ADMIN) approuve des notes (403 sinon).
     */
    public function authorize(): bool
    {
        return GradeValidation::canBeValidatedBy($this->user());
    }

    /**
     * Le commentaire est facultatif quand on approuve.
     */
    public function rules(): array
    {
        return [
            'comments' => ['nullable', 'string'],
        ];
    }
}

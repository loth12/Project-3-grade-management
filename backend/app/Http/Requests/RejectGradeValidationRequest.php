<?php

namespace App\Http\Requests;

use App\Models\GradeValidation;
use Illuminate\Foundation\Http\FormRequest;

class RejectGradeValidationRequest extends FormRequest
{
    /**
     * Seul un validateur (ADMIN) rejette des notes (403 sinon).
     */
    public function authorize(): bool
    {
        return GradeValidation::canBeValidatedBy($this->user());
    }

    /**
     * Pas de rejet sans raison : l'enseignant doit savoir quoi corriger.
     */
    public function rules(): array
    {
        return [
            'comments' => ['required', 'string', 'min:3'],
        ];
    }

    /**
     * Message clair pour le frontend.
     */
    public function messages(): array
    {
        return [
            'comments.required' => 'Un commentaire est obligatoire pour rejeter des notes.',
        ];
    }
}

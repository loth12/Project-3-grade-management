<?php

namespace App\Http\Requests;

use App\Models\Grade;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGradeRequest extends FormRequest
{
    /**
     * Seuls ADMIN et TEACHER peuvent modifier une note (403 sinon).
     */
    public function authorize(): bool
    {
        return Grade::canBeManagedBy($this->user());
    }

    /**
     * Règles de modification : on renvoie le nouveau statut et la nouvelle note,
     * avec un motif obligatoire qui sera gardé dans l'historique.
     */
    public function rules(): array
    {
        $grade = $this->route('grade');

        return [
            'status' => ['required', Rule::in(Grade::STATUSES)],

            'score' => [
                'required_if:status,'.Grade::STATUS_GRADED,
                'prohibited_unless:status,'.Grade::STATUS_GRADED,
                'nullable',
                'numeric',
                'min:0',
                'max:'.$grade->assessment->max_score,
            ],

            'comments' => ['nullable', 'string'],

            'reason' => ['required', 'string', 'min:3'],
        ];
    }
}

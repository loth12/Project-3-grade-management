<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GradeValidationResource extends JsonResource
{
    /**
     * Forme JSON d'une soumission : qui a soumis, qui a décidé, quand, et pourquoi.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'assessment_id' => $this->assessment_id,
            'status' => $this->status,
            'submitted_by' => [
                'id' => $this->submitted_by,
                'name' => $this->whenLoaded('submitter', fn () => $this->submitter->name),
            ],
            'validated_by' => $this->validated_by === null ? null : [
                'id' => $this->validated_by,
                'name' => $this->whenLoaded('validator', fn () => $this->validator?->name),
            ],
            'comments' => $this->comments,
            'validated_at' => $this->validated_at,
            'created_at' => $this->created_at,
        ];
    }
}

<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AssessmentResource extends JsonResource
{
    /**
     * Forme JSON d'une évaluation.
     * is_locked indique au frontend s'il peut encore modifier les notes.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'assessment_date' => $this->assessment_date?->format('Y-m-d'),
            'max_score' => (float) $this->max_score,
            'weight' => (float) $this->weight,
            'assessment_type_id' => $this->assessment_type_id,
            'assessment_type' => new AssessmentTypeResource($this->whenLoaded('assessmentType')),
            'class_subject_id' => $this->class_subject_id,
            'class_id' => $this->class_id,
            'academic_year_id' => $this->academic_year_id,
            'academic_period_id' => $this->academic_period_id,
            'grading_scale_id' => $this->grading_scale_id,
            'is_locked' => $this->isLocked(),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}

<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Format JSON d'une ligne d'historique de note.
 */
class GradeHistoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'grade_id' => $this->grade_id,
            'old_status' => $this->old_status,
            'old_score' => $this->old_score === null ? null : (float) $this->old_score,
            'new_status' => $this->new_status,
            'new_score' => $this->new_score === null ? null : (float) $this->new_score,
            'reason' => $this->reason,
            'changed_by' => [
                'id' => $this->changed_by,
                'name' => $this->whenLoaded('changedBy', fn () => $this->changedBy->name),
            ],
            'created_at' => $this->created_at,
        ];
    }
}

<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AssessmentResource extends JsonResource
{

    public function toArray(Request $request): array
    {
        return [
            'id'=>$this->id,
            'title'=>$this->title,
            'max_score'=>$this->max_score,
            'weight'=>$this->weight,
            'assessment_date'=>$this->assessment_date,
            'description'=>$this->description,
            'assessment_type'=>new AssessmentTypeResource($this->whenLoaded('assessmentType')),
            'created_at'=>$this->created_at,
        ];
    }
}

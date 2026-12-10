<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAssessmentTypeRequest;
use App\Http\Requests\UpdateAssessmentTypeRequest;
use App\Http\Resources\AssessmentTypeResource;
use App\Models\AssessmentType;
use Illuminate\Http\JsonResponse;

class AssessmentTypeController extends Controller
{
    // 1. LISTER tous les types
    public function index(): JsonResponse
    {
        $types = AssessmentType::all();
        return response()->json([
            'data' => AssessmentTypeResource::collection($types)
        ]);
    }

    // 2. CRÉER un type
    public function store(StoreAssessmentTypeRequest $request): JsonResponse
    {
        $type = AssessmentType::create($request->validated());
        return response()->json([
            'data' => new AssessmentTypeResource($type)
        ], 201);
    }

    // 3. VOIR un seul type
    public function show(AssessmentType $assessmentType): JsonResponse
    {
        return response()->json([
            'data' => new AssessmentTypeResource($assessmentType)
        ]);
    }

    // 4. MODIFIER un type
    public function update(UpdateAssessmentTypeRequest $request, AssessmentType $assessmentType): JsonResponse
    {
        $assessmentType->update($request->validated());
        return response()->json([
            'data' => new AssessmentTypeResource($assessmentType)
        ]);
    }

    // 5. SUPPRIMER un type
    public function destroy(AssessmentType $assessmentType): JsonResponse
    {
        // Si le type est déjà utilisé par une éval, on refuse
        if ($assessmentType->assessments()->exists()) {
            return response()->json([
                'message' => 'Ce type est deja utilise par une evaluation, suppression impossible.'
            ], 409);
        }

        $assessmentType->delete();

        return response()->json([
            'message' => 'Type supprime avec succes.'
        ]);
    }
}


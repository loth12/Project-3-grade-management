<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAssessmentRequest;
use App\Http\Requests\UpdateAssessmentRequest;
use App\Http\Resources\AssessmentResource;
use App\Models\Assessment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AssessmentController extends Controller
{
    // 1. LISTER avec filtres optionnels
    public function index(Request $request): JsonResponse
    {
        $query = Assessment::with('assessmentType');

        // Filtre par matière
        if ($request->filled('class_subject_id')) {
            $query->where('class_subject_id', $request->class_subject_id);
        }

        // Filtre par période
        if ($request->filled('academic_period_id')) {
            $query->where('academic_period_id', $request->academic_period_id);
        }

        // Filtre par type
        if ($request->filled('assessment_type_id')) {
            $query->where('assessment_type_id', $request->assessment_type_id);
        }

        // Filtre par classe (on passe par la matière)
        if ($request->filled('class_id')) {
            $query->whereHas('classSubject', function ($q) use ($request) {
                $q->where('school_class_id', $request->class_id);
            });
        }

        $assessments = $query->get();

        return response()->json([
            'data' => AssessmentResource::collection($assessments)
        ]);
    }

    // 2. CRÉER
    public function store(StoreAssessmentRequest $request): JsonResponse
    {
        $assessment = Assessment::create($request->validated());
        $assessment->load('assessmentType');

        return response()->json([
            'data' => new AssessmentResource($assessment)
        ], 201);
    }

    // 3. VOIR une seule
    public function show(Assessment $assessment): JsonResponse
    {
        $assessment->load('assessmentType');
        return response()->json([
            'data' => new AssessmentResource($assessment)
        ]);
    }

    // 4. MODIFIER - avec la règle du max_score
    public function update(UpdateAssessmentRequest $request, Assessment $assessment): JsonResponse
    {
        $data = $request->validated();

        // Si on veut baisser le max_score
        if (isset($data['max_score'])) {
            $maxNote = $assessment->grades()->max('score');
            // Si une note déjà mise est plus grande que le nouveau max
            if ($maxNote !== null && $data['max_score'] < $maxNote) {
                return response()->json([
                    'message' => "Impossible de baisser le max_score en dessous d'une note deja enregistree ($maxNote)."
                ], 409);
            }
        }

        $assessment->update($data);
        $assessment->load('assessmentType');

        return response()->json([
            'data' => new AssessmentResource($assessment)
        ]);
    }

    // 5. SUPPRIMER - avec la règle des notes
    public function destroy(Assessment $assessment): JsonResponse
    {
        if ($assessment->grades()->exists()) {
            return response()->json([
                'message' => 'Cette evaluation a deja des notes, suppression impossible.'
            ], 409);
        }

        $assessment->delete();

        return response()->json([
            'message' => 'Evaluation supprimee avec succes.'
        ]);
    }
}
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAssessmentRequest;
use App\Http\Requests\UpdateAssessmentRequest;
use App\Http\Resources\AssessmentResource;
use App\Models\Assessment;
use App\Services\AssessmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AssessmentController extends Controller
{
    /**
     * Laravel injecte automatiquement le service.
     */
    public function __construct(private AssessmentService $assessmentService)
    {
    }

    /**
     * Liste des évaluations, filtrable par classe, matière de classe, période et type.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorizeAccess($request);

        $assessments = Assessment::with('assessmentType')
            ->when($request->query('class_id'), fn ($q, $id) => $q->where('class_id', $id))
            ->when($request->query('class_subject_id'), fn ($q, $id) => $q->where('class_subject_id', $id))
            ->when($request->query('academic_period_id'), fn ($q, $id) => $q->where('academic_period_id', $id))
            ->when($request->query('assessment_type_id'), fn ($q, $id) => $q->where('assessment_type_id', $id))
            ->orderBy('assessment_date')
            ->orderBy('id')
            ->paginate(50);

        return AssessmentResource::collection($assessments);
    }

    /**
     * Créer une évaluation (class_id et academic_year_id déduits par le service).
     */
    public function store(StoreAssessmentRequest $request): JsonResponse
    {
        $assessment = $this->assessmentService->create($request->validated());

        return (new AssessmentResource($assessment->load('assessmentType')))->response()->setStatusCode(201);
    }

    /**
     * Afficher une évaluation.
     */
    public function show(Request $request, Assessment $assessment): AssessmentResource
    {
        $this->authorizeAccess($request);

        return new AssessmentResource($assessment->load('assessmentType'));
    }

    /**
     * Modifier une évaluation (409 si verrouillée ou incompatible avec les notes déjà saisies).
     */
    public function update(UpdateAssessmentRequest $request, Assessment $assessment): AssessmentResource
    {
        return new AssessmentResource($this->assessmentService->update($assessment, $request->validated()));
    }

    /**
     * Supprimer une évaluation (409 si verrouillée, avec des notes ou un historique de validation).
     */
    public function destroy(Request $request, Assessment $assessment): JsonResponse
    {
        $this->authorizeAccess($request);

        $this->assessmentService->delete($assessment);

        return response()->json(['message' => 'Evaluation supprimee avec succes.']);
    }

    /**
     * Accès réservé à ADMIN et TEACHER (403 sinon).
     * Pour la création et la modification, ce contrôle est fait dans les Form Requests.
     */
    private function authorizeAccess(Request $request): void
    {
        abort_unless(Assessment::canBeManagedBy($request->user()), 403, 'Acces reserve aux administrateurs et enseignants.');
    }
}

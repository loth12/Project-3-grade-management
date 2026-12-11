<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ApproveGradeValidationRequest;
use App\Http\Requests\RejectGradeValidationRequest;
use App\Http\Resources\GradeValidationResource;
use App\Models\Assessment;
use App\Models\GradeValidation;
use App\Services\GradeValidationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class GradeValidationController extends Controller
{
    /**
     * Laravel injecte automatiquement le service.
     */
    public function __construct(private GradeValidationService $validationService)
    {
    }

    /**
     * Liste des soumissions, de la plus récente à la plus ancienne, filtrable par évaluation et statut.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorizeAccess($request);

        $validations = GradeValidation::with(['submitter', 'validator'])
            ->when($request->query('assessment_id'), fn ($q, $id) => $q->where('assessment_id', $id))
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->latest()
            ->latest('id')
            ->paginate(50);

        return GradeValidationResource::collection($validations);
    }

    /**
     * Afficher une soumission.
     */
    public function show(Request $request, GradeValidation $gradeValidation): GradeValidationResource
    {
        $this->authorizeAccess($request);

        return new GradeValidationResource($gradeValidation->load(['submitter', 'validator']));
    }

    /**
     * Soumettre les notes d'une évaluation (ADMIN ou TEACHER).
     */
    public function submit(Request $request, Assessment $assessment): JsonResponse
    {
        $this->authorizeAccess($request);

        $validation = $this->validationService->submit($assessment, $request->user());

        return (new GradeValidationResource($validation->load('submitter')))->response()->setStatusCode(201);
    }

    /**
     * Approuver une soumission (ADMIN, jamais sa propre soumission).
     */
    public function approve(ApproveGradeValidationRequest $request, GradeValidation $gradeValidation): GradeValidationResource
    {
        return new GradeValidationResource(
            $this->validationService->approve($gradeValidation, $request->user(), $request->validated('comments'))
        );
    }

    /**
     * Rejeter une soumission avec un commentaire obligatoire (ADMIN, jamais sa propre soumission).
     */
    public function reject(RejectGradeValidationRequest $request, GradeValidation $gradeValidation): GradeValidationResource
    {
        return new GradeValidationResource(
            $this->validationService->reject($gradeValidation, $request->user(), $request->validated('comments'))
        );
    }

    /**
     * Lecture et soumission réservées à ADMIN et TEACHER (403 sinon).
     */
    private function authorizeAccess(Request $request): void
    {
        abort_unless(Assessment::canBeManagedBy($request->user()), 403, 'Acces reserve aux administrateurs et enseignants.');
    }
}

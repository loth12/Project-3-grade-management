<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\BulkStoreGradeRequest;
use App\Http\Requests\StoreGradeRequest;
use App\Http\Requests\UpdateGradeRequest;
use App\Http\Resources\GradeHistoryResource;
use App\Http\Resources\GradeResource;
use App\Models\Assessment;
use App\Models\Grade;
use App\Services\GradeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class GradeController extends Controller
{
    /**
     * Laravel injecte automatiquement le service (injection de dépendances).
     */
    public function __construct(private GradeService $gradeService)
    {
    }

    /**
     * Liste des notes, filtrable par évaluation, inscription, classe ou statut.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorizeGradeAccess($request);

        $grades = Grade::query()
            ->when($request->query('assessment_id'), fn ($q, $id) => $q->where('assessment_id', $id))
            ->when($request->query('enrollment_id'), fn ($q, $id) => $q->where('enrollment_id', $id))
            ->when($request->query('class_id'), fn ($q, $id) => $q->where('class_id', $id))
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->orderBy('id')
            ->paginate(50);

        return GradeResource::collection($grades);
    }

    /**
     * Saisie d'une note.
     */
    public function store(StoreGradeRequest $request): JsonResponse
    {
        $data = $request->validated();
        $assessment = Assessment::findOrFail($data['assessment_id']);

        $grade = $this->gradeService->create($assessment, $data);

        return (new GradeResource($grade))->response()->setStatusCode(201);
    }

    /**
     * Saisie en lot des notes d'une classe pour une évaluation.
     */
    public function bulkStore(BulkStoreGradeRequest $request, Assessment $assessment): JsonResponse
    {
        $grades = $this->gradeService->createMany($assessment, $request->validated('grades'));

        return GradeResource::collection($grades)->response()->setStatusCode(201);
    }

    /**
     * Afficher une note.
     */
    public function show(Request $request, Grade $grade): GradeResource
    {
        $this->authorizeGradeAccess($request);

        return new GradeResource($grade);
    }

    /**
     * Modifier une note (motif obligatoire, historique automatique).
     */
    public function update(UpdateGradeRequest $request, Grade $grade): GradeResource
    {
        $grade = $this->gradeService->update($grade, $request->validated(), $request->user());

        return new GradeResource($grade);
    }

    /**
     * Supprimer une note (refusé si verrouillée ou déjà modifiée).
     */
    public function destroy(Request $request, Grade $grade): JsonResponse
    {
        $this->authorizeGradeAccess($request);

        $this->gradeService->delete($grade);

        return response()->json(['message' => 'Note supprimée.'], 200);
    }

    /**
     * Historique des modifications d'une note, du plus récent au plus ancien.
     */
    public function histories(Request $request, Grade $grade): AnonymousResourceCollection
    {
        $this->authorizeGradeAccess($request);

        return GradeHistoryResource::collection($grade->histories()->with('changedBy')->get());
    }

    /**
     * Refuse l'accès (403) à tout rôle autre que ADMIN et TEACHER.
     * Pour la création et la modification, ce contrôle est fait dans les Form Requests.
     */
    private function authorizeGradeAccess(Request $request): void
    {
        abort_unless(
            Grade::canBeManagedBy($request->user()),
            403,
            'Seuls un administrateur ou un enseignant peuvent accéder aux notes.'
        );
    }
}

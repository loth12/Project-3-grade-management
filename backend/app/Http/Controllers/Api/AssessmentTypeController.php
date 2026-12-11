<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAssessmentTypeRequest;
use App\Http\Requests\UpdateAssessmentTypeRequest;
use App\Http\Resources\AssessmentTypeResource;
use App\Models\AssessmentType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AssessmentTypeController extends Controller
{
    /**
     * Liste des types d'évaluation, par ordre alphabétique.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorizeRead($request);

        return AssessmentTypeResource::collection(AssessmentType::orderBy('name')->get());
    }

    /**
     * Créer un type (ADMIN, contrôlé dans la Form Request).
     */
    public function store(StoreAssessmentTypeRequest $request): JsonResponse
    {
        $type = AssessmentType::create($request->validated());

        return (new AssessmentTypeResource($type))->response()->setStatusCode(201);
    }

    /**
     * Afficher un type.
     */
    public function show(Request $request, AssessmentType $assessmentType): AssessmentTypeResource
    {
        $this->authorizeRead($request);

        return new AssessmentTypeResource($assessmentType);
    }

    /**
     * Modifier un type (ADMIN, contrôlé dans la Form Request).
     */
    public function update(UpdateAssessmentTypeRequest $request, AssessmentType $assessmentType): AssessmentTypeResource
    {
        $assessmentType->update($request->validated());

        return new AssessmentTypeResource($assessmentType);
    }

    /**
     * Supprimer un type : refusé (409) s'il est déjà utilisé par une évaluation.
     */
    public function destroy(Request $request, AssessmentType $assessmentType): JsonResponse
    {
        abort_unless(AssessmentType::canBeWrittenBy($request->user()), 403, "Seul un administrateur peut supprimer un type d'evaluation.");

        if ($assessmentType->assessments()->exists()) {
            abort(409, 'Ce type est deja utilise par une evaluation, suppression impossible.');
        }

        $assessmentType->delete();

        return response()->json(['message' => 'Type supprime avec succes.']);
    }

    /**
     * Lecture réservée à ADMIN et TEACHER (403 sinon).
     */
    private function authorizeRead(Request $request): void
    {
        abort_unless(AssessmentType::canBeReadBy($request->user()), 403, "Acces reserve aux administrateurs et enseignants.");
    }
}

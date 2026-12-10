<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEducationLevelRequest;
use App\Http\Requests\UpdateEducationLevelRequest;
use App\Models\EducationLevel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EducationLevelController extends Controller
{
    /**
     * Ensure that only administrators can manage education levels.
     */
    private function authorizeAdmin(Request $request): void
    {
        abort_unless(
            $request->user()?->role === 'ADMIN',
            403,
            'Only administrators can manage education levels.'
        );
    }

    /**
     * Display a listing of education levels.
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        $educationLevels = EducationLevel::query()
            ->orderBy('display_order')
            ->orderBy('name')
            ->paginate(15);

        return response()->json($educationLevels);
    }

    /**
     * Store a newly created education level.
     */
    public function store(StoreEducationLevelRequest $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        $educationLevel = EducationLevel::create($request->validated());

        return response()->json([
            'message' => 'Education level created successfully.',
            'education_level' => $educationLevel,
        ], 201);
    }

    /**
     * Display the specified education level.
     */
    public function show(
        Request $request,
        EducationLevel $educationLevel
    ): JsonResponse {
        $this->authorizeAdmin($request);

        return response()->json([
            'education_level' => $educationLevel,
        ]);
    }

    /**
     * Update the specified education level.
     */
    public function update(
        UpdateEducationLevelRequest $request,
        EducationLevel $educationLevel
    ): JsonResponse {
        $this->authorizeAdmin($request);

        $educationLevel->update($request->validated());

        return response()->json([
            'message' => 'Education level updated successfully.',
            'education_level' => $educationLevel->refresh(),
        ]);
    }

    /**
     * Remove the specified education level.
     */
    public function destroy(
        Request $request,
        EducationLevel $educationLevel
    ): JsonResponse {
        $this->authorizeAdmin($request);

        // Prevent deletion while school classes use this education level.
        if ($educationLevel->classes()->exists()) {
            return response()->json([
                'message' => 'This education level cannot be deleted because it is assigned to one or more school classes.',
            ], 409);
        }

        $educationLevel->delete();

        return response()->json([
            'message' => 'Education level deleted successfully.',
        ]);
    }
}

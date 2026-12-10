<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEducationProgramRequest;
use App\Http\Requests\UpdateEducationProgramRequest;
use App\Models\EducationProgram;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EducationProgramController extends Controller
{
    /**
     * Ensure that only administrators can manage education programs.
     */
    private function authorizeAdmin(Request $request): void
    {
        abort_unless(
            $request->user()?->role === 'ADMIN',
            403,
            'Only administrators can manage education programs.'
        );
    }

    /**
     * Display a listing of education programs.
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        $educationPrograms = EducationProgram::query()
            ->orderBy('name')
            ->paginate(15);

        return response()->json($educationPrograms);
    }

    /**
     * Store a newly created education program.
     */
    public function store(
        StoreEducationProgramRequest $request
    ): JsonResponse {
        $this->authorizeAdmin($request);

        $educationProgram = EducationProgram::create(
            $request->validated()
        );

        $educationProgram->refresh();

        return response()->json([
            'message' => 'Education program created successfully.',
            'education_program' => $educationProgram,
        ], 201);
    }

    /**
     * Display the specified education program.
     */
    public function show(
        Request $request,
        EducationProgram $educationProgram
    ): JsonResponse {
        $this->authorizeAdmin($request);

        return response()->json([
            'education_program' => $educationProgram,
        ]);
    }

    /**
     * Update the specified education program.
     */
    public function update(
        UpdateEducationProgramRequest $request,
        EducationProgram $educationProgram
    ): JsonResponse {
        $this->authorizeAdmin($request);

        $educationProgram->update($request->validated());

        return response()->json([
            'message' => 'Education program updated successfully.',
            'education_program' => $educationProgram->refresh(),
        ]);
    }

    /**
     * Remove the specified education program.
     */
    public function destroy(
        Request $request,
        EducationProgram $educationProgram
    ): JsonResponse {
        $this->authorizeAdmin($request);

        if (
            $educationProgram->specializations()->exists()
            || $educationProgram->classes()->exists()
        ) {
            return response()->json([
                'message' => 'This education program cannot be deleted because it is associated with specializations or school classes.',
            ], 422);
        }

        $educationProgram->delete();

        return response()->json([
            'message' => 'Education program deleted successfully.',
        ]);
    }
}

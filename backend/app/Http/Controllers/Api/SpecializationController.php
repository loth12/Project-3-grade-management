<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSpecializationRequest;
use App\Http\Requests\UpdateSpecializationRequest;
use App\Models\Specialization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SpecializationController extends Controller
{
    /**
     * Ensure that only administrators can manage specializations.
     */
    private function authorizeAdmin(Request $request): void
    {
        abort_unless(
            $request->user()?->role === 'ADMIN',
            403,
            'Only administrators can manage specializations.'
        );
    }

    /**
     * Display a listing of specializations.
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        $specializations = Specialization::query()
            ->with('educationProgram')
            ->orderBy('education_program_id')
            ->orderBy('display_order')
            ->orderBy('name')
            ->paginate(15);

        return response()->json($specializations);
    }

    /**
     * Store a newly created specialization.
     */
    public function store(
        StoreSpecializationRequest $request
    ): JsonResponse {
        $this->authorizeAdmin($request);

        $specialization = Specialization::create(
            $request->validated()
        );

       $specialization->refresh()->load('educationProgram');

        return response()->json([
            'message' => 'Specialization created successfully.',
            'specialization' => $specialization,
        ], 201);
    }

    /**
     * Display the specified specialization.
     */
    public function show(
        Request $request,
        Specialization $specialization
    ): JsonResponse {
        $this->authorizeAdmin($request);

        $specialization->load('educationProgram');

        return response()->json([
            'specialization' => $specialization,
        ]);
    }

    /**
     * Update the specified specialization.
     */
    public function update(
        UpdateSpecializationRequest $request,
        Specialization $specialization
    ): JsonResponse {
        $this->authorizeAdmin($request);

        $specialization->update($request->validated());

        $specialization->refresh()->load('educationProgram');

        return response()->json([
            'message' => 'Specialization updated successfully.',
            'specialization' => $specialization,
        ]);
    }

    /**
     * Remove the specified specialization.
     */
    public function destroy(
        Request $request,
        Specialization $specialization
    ): JsonResponse {
        $this->authorizeAdmin($request);

        if ($specialization->classes()->exists()) {
            return response()->json([
                'message' => 'This specialization cannot be deleted because it is associated with school classes.',
            ], 422);
        }

        $specialization->delete();

        return response()->json([
            'message' => 'Specialization deleted successfully.',
        ]);
    }
}

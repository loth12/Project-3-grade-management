<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreGuardianRequest;
use App\Http\Requests\UpdateGuardianRequest;
use App\Models\Guardian;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GuardianController extends Controller
{
    /**
     * Ensure that only administrators can manage guardian records.
     */
    private function authorizeAdmin(Request $request): void
    {
        abort_unless(
            $request->user()?->role === 'ADMIN',
            403,
            'Only administrators can manage guardian records.'
        );
    }

    /**
     * Display a listing of guardians.
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        $guardians = Guardian::with('students')
            ->latest()
            ->paginate(15);

        return response()->json($guardians);
    }

    /**
     * Store a newly created guardian.
     */
    public function store(StoreGuardianRequest $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        $guardian = Guardian::create($request->validated());

        return response()->json([
            'message' => 'Guardian created successfully.',
            'guardian' => $guardian->load('students'),
        ], 201);
    }

    /**
     * Display the specified guardian.
     */
    public function show(
        Request $request,
        Guardian $guardian
    ): JsonResponse {
        $this->authorizeAdmin($request);

        return response()->json([
            'guardian' => $guardian->load('students'),
        ]);
    }

    /**
     * Update the specified guardian.
     */
    public function update(
        UpdateGuardianRequest $request,
        Guardian $guardian
    ): JsonResponse {
        $this->authorizeAdmin($request);

        $guardian->update($request->validated());

        return response()->json([
            'message' => 'Guardian updated successfully.',
            'guardian' => $guardian->fresh('students'),
        ]);
    }

    /**
     * Remove the specified guardian.
     */
    public function destroy(
        Request $request,
        Guardian $guardian
    ): JsonResponse {
        $this->authorizeAdmin($request);

        if ($guardian->studentGuardians()->exists()) {
            return response()->json([
                'message' => 'This guardian cannot be deleted because they are associated with students.',
            ], 409);
        }

        if ($guardian->user_id !== null) {
            return response()->json([
                'message' => 'This guardian cannot be deleted while linked to a user account. Unlink the account first.',
            ], 409);
        }

        $guardian->delete();

        return response()->json([
            'message' => 'Guardian deleted successfully.',
        ]);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDeliberationResultRequest;
use App\Http\Requests\UpdateDeliberationResultRequest;
use App\Models\DeliberationResult;
use App\Models\User;
use App\Services\DeliberationResultService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeliberationResultController extends Controller
{
    private const WITH = [
        'deliberation.academicPeriod.academicYear',
        'deliberation.schoolClass.educationLevel',
        'deliberation.schoolClass.educationProgram',
        'deliberation.schoolClass.specialization',
        'deliberation.schoolClass.academicYear',
        'enrollment.student',
        'enrollment.schoolClass.educationLevel',
        'enrollment.schoolClass.educationProgram',
        'enrollment.schoolClass.specialization',
        'enrollment.schoolClass.academicYear',
        'enrollment.academicYear',
        'classSubject.schoolClass.educationLevel',
        'classSubject.schoolClass.educationProgram',
        'classSubject.schoolClass.specialization',
        'classSubject.schoolClass.academicYear',
        'classSubject.subject',
        'submitter',
        'validator',
    ];

    public function __construct(
        private DeliberationResultService $deliberationResultService
    ) {
    }

    /**
     * Display deliberation results.
     *
     * Administrators can see all results.
     * Teachers can only see their own proposals.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        abort_unless(
            in_array($user?->role, ['ADMIN', 'TEACHER'], true),
            403,
            'You are not authorized to view deliberation results.'
        );

        if ($user->role === User::ROLE_TEACHER) {
            abort_unless(
                $user->teacher && $user->teacher->is_active === true,
                403,
                'Your account is not linked to an active teacher profile.'
            );
        }

        $query = DeliberationResult::query()->with(self::WITH);

        if ($user->role === 'TEACHER') {
            $query->where('submitted_by', $user->id);
        }

        $results = $query
            ->latest()
            ->paginate(15);

        return response()->json([
            'deliberation_results' => $results,
        ], 200);
    }

    /**
     * Submit a teacher proposal or create an official result.
     */
    public function store(StoreDeliberationResultRequest $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        if ($user->role === 'TEACHER') {
            $result = $this->deliberationResultService->submitProposal(
                $validated,
                (int) $user->id
            );

            return response()->json([
                'message' => 'Deliberation proposal submitted successfully.',
                'deliberation_result' => $result,
            ], 201);
        }

        $result = $this->deliberationResultService->createOfficialResult(
            (int) $validated['deliberation_id'],
            (int) $validated['enrollment_id'],
            (int) $user->id
        );

        return response()->json([
            'message' => 'Official deliberation result created successfully.',
            'deliberation_result' => $result,
        ], 201);
    }

    /**
     * Display a specific deliberation result.
     */
    public function show(
        Request $request,
        DeliberationResult $deliberation_result
    ): JsonResponse {
        $user = $request->user();

        $isAdmin = $user?->role === 'ADMIN';

        $isOwner = $user?->role === 'TEACHER'
            && (int) $deliberation_result->submitted_by === (int) $user->id;

        if ($user?->role === User::ROLE_TEACHER) {
            $isOwner = $isOwner && $user->teacher !== null && $user->teacher->is_active === true;
        }

        abort_unless(
            $isAdmin || $isOwner,
            403,
            'You are not authorized to view this deliberation result.'
        );

        $deliberation_result->load(self::WITH);

        return response()->json([
            'deliberation_result' => $deliberation_result,
        ], 200);
    }

    /**
     * Update a teacher proposal.
     *
     * Administrators review proposals through the service.
     * Teachers can only update their own pending proposal comments.
     */
    public function update(
        UpdateDeliberationResultRequest $request,
        DeliberationResult $deliberation_result
    ): JsonResponse {
        $user = $request->user();
        $validated = $request->validated();

        if ($user->role === 'ADMIN') {
            $updatedResult = $this->deliberationResultService->reviewProposal(
                $deliberation_result,
                $validated,
                (int) $user->id
            );

            return response()->json([
                'message' => 'Deliberation proposal reviewed successfully.',
                'deliberation_result' => $updatedResult,
            ], 200);
        }

        // Teachers can only update comments on their own pending proposals.
        $updatedResult = DB::transaction(function () use (
            $deliberation_result,
            $validated
        ) {
            $result = DeliberationResult::query()
                ->whereKey($deliberation_result->id)
                ->lockForUpdate()
                ->firstOrFail();

            $deliberation = DB::table('deliberations')
                ->where('id', $result->deliberation_id)
                ->lockForUpdate()
                ->first();

            abort_unless(
                $result->status === DeliberationResult::STATUS_PENDING
                && $deliberation
                && $deliberation->status === 'DRAFT',
                409,
                'Only pending proposals in draft deliberations can be edited.'
            );

            $result->update([
                'comments' => array_key_exists('comments', $validated)
                    ? $validated['comments']
                    : $result->comments,
            ]);

            return $result->fresh();
        });

        return response()->json([
            'message' => 'Deliberation proposal comments updated successfully.',
            'deliberation_result' => $updatedResult,
        ], 200);
    }

    /**
     * Delete a pending or rejected proposal.
     *
     * Accepted proposals and official results cannot be deleted.
     */
    public function destroy(
        Request $request,
        DeliberationResult $deliberation_result
    ): JsonResponse {
        abort_unless(
            $request->user()?->role === 'ADMIN',
            403,
            'Only administrators can delete deliberation results.'
        );

        DB::transaction(function () use ($deliberation_result) {

            $result = DeliberationResult::query()
                ->whereKey($deliberation_result->id)
                ->lockForUpdate()
                ->firstOrFail();

            $deliberation = DB::table('deliberations')
                ->where('id', $result->deliberation_id)
                ->lockForUpdate()
                ->first();

            if (!$deliberation || $deliberation->status !== 'DRAFT') {
                abort(
                    409,
                    'Results can only be deleted during a draft deliberation.'
                );
            }

            if (
                $result->submitted_by === null ||
                !in_array($result->status, ['PENDING', 'REJECTED'], true)
            ) {
                abort(
                    409,
                    'Only pending or rejected teacher proposals can be deleted.'
                );
            }

            $result->delete();
        });

        return response()->json([
            'message' => 'Deliberation proposal deleted successfully.',
        ], 200);
    }
}

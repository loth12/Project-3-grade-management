<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDeliberationRequest;
use App\Http\Requests\UpdateDeliberationRequest;
use App\Models\Deliberation;
use App\Services\DeliberationResultService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeliberationController extends Controller
{
    public function __construct(
        private DeliberationResultService $deliberationResultService
    ) {}

    /**
     * Ensure that only administrators can manage deliberations.
     */
    private function authorizeAdmin(Request $request): void
    {
        abort_unless(
            $request->user()?->role === 'ADMIN',
            403,
            'Only administrators can manage deliberations.'
        );
    }

    /**
     * Display a listing of deliberations.
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        $deliberations = Deliberation::with([
            'academicPeriod',
            'schoolClass',
            'conductor',
        ])
            ->latest()
            ->paginate(15);

        return response()->json($deliberations);
    }

    /**
     * Store a newly created deliberation.
     */
    public function store(StoreDeliberationRequest $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        $deliberation = Deliberation::create([
            ...$request->validated(),
            'conducted_by' => $request->user()->id,
        ]);

        return response()->json([
            'message' => 'Deliberation created successfully.',
            'deliberation' => $deliberation->load([
                'academicPeriod',
                'schoolClass',
                'conductor',
            ]),
        ], 201);
    }

    /**
     * Display the specified deliberation.
     */
    public function show(
        Request $request,
        Deliberation $deliberation
    ): JsonResponse {
        $this->authorizeAdmin($request);

        return response()->json([
            'deliberation' => $deliberation->load([
                'academicPeriod',
                'schoolClass',
                'conductor',
                'deliberationResults',
            ]),
        ]);
    }

    /**
     * Update the specified deliberation.
     */
    public function update(
        UpdateDeliberationRequest $request,
        Deliberation $deliberation
    ): JsonResponse {
        $this->authorizeAdmin($request);

        $data = $request->validated();

        $updatedDeliberation = DB::transaction(function () use ($deliberation, $data) {
            $lockedDeliberation = Deliberation::query()
                ->whereKey($deliberation->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Protect existing results from changes to their class or period.
            if ($lockedDeliberation->deliberationResults()->exists()) {
                $classChanged = isset($data['class_id'])
                    && (int) $data['class_id'] !== $lockedDeliberation->class_id;

                $periodChanged = isset($data['academic_period_id'])
                    && (int) $data['academic_period_id'] !== $lockedDeliberation->academic_period_id;

                abort_if(
                    $classChanged || $periodChanged,
                    409,
                    'The class or academic period cannot be changed because deliberation results already exist.'
                );
            }

            $effectiveStatus = $data['status'] ?? $lockedDeliberation->status;
            if (
                $effectiveStatus === 'COMPLETED'
                && $lockedDeliberation->status !== 'COMPLETED'
            ) {
                $this->deliberationResultService->assertCanComplete($lockedDeliberation);
            }

            $lockedDeliberation->update($data);

            return $lockedDeliberation->fresh([
                'academicPeriod',
                'schoolClass',
                'conductor',
            ]);
        });

        return response()->json([
            'message' => 'Deliberation updated successfully.',
            'deliberation' => $updatedDeliberation,
        ]);
    }

    /**
     * Remove the specified deliberation.
     */
    public function destroy(
        Request $request,
        Deliberation $deliberation
    ): JsonResponse {
        $this->authorizeAdmin($request);

        if ($deliberation->deliberationResults()->exists()) {
            return response()->json([
                'message' => 'This deliberation cannot be deleted because it has associated results.',
            ], 409);
        }

        $deliberation->delete();

        return response()->json([
            'message' => 'Deliberation deleted successfully.',
        ]);
    }
}

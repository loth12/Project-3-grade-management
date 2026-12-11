<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreGradeRequest;
use App\Http\Requests\UpdateGradeRequest;
use App\Models\Grade;
use App\Services\GradeService;
use Illuminate\Http\Request;

class GradeController extends Controller
{
    public function __construct(
        private GradeService $gradeService
    ) {}

    private function authorizeAdmin(Request $request): void
    {
        abort_unless(
            $request->user()?->role === 'ADMIN',
            403,
            'Only administrators can manage grades.'
        );
    }

    public function index(Request $request)
    {
        $this->authorizeAdmin($request);

        $grades = Grade::with([
            'enrollment',
            'assessment',
            'schoolClass',
        ])
            ->orderByDesc('created_at')
            ->paginate(15);

        return response()->json($grades);
    }

    public function store(StoreGradeRequest $request)
    {
        $this->authorizeAdmin($request);

        $grade = $this->gradeService->createGrade(
            $request->validated()
        );

        $grade->load([
            'enrollment',
            'assessment',
            'schoolClass',
        ]);

        return response()->json([
            'message' => 'Grade created successfully.',
            'data' => $grade,
        ], 201);
    }

    public function show(Request $request, Grade $grade)
    {
        $this->authorizeAdmin($request);

        $grade->load([
            'enrollment',
            'assessment',
            'schoolClass',
        ]);

        return response()->json([
            'data' => $grade,
        ]);
    }

    public function update(UpdateGradeRequest $request, Grade $grade)
    {
        $this->authorizeAdmin($request);

        $grade = $this->gradeService->updateGrade(
            $grade,
            $request->validated(),
            $request->user()->id
        );

        $grade->load([
            'enrollment',
            'assessment',
            'schoolClass',
        ]);

        return response()->json([
            'message' => 'Grade updated successfully.',
            'data' => $grade,
        ]);
    }

    public function destroy(Request $request, Grade $grade)
    {
        $this->authorizeAdmin($request);

        $deleted = $this->gradeService->deleteGrade($grade);

        if (!$deleted) {
            return response()->json([
                'message' => 'This grade cannot be deleted because it has history records.',
            ], 409);
        }

        return response()->json([
            'message' => 'Grade deleted successfully.',
        ]);
    }
}

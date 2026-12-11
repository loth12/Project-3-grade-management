<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreGradeValidationRequest;
use App\Http\Requests\UpdateGradeValidationRequest;
use App\Models\GradeValidation;
use App\Services\GradeValidationService;
use Illuminate\Http\Request;

class GradeValidationController extends Controller
{
    public function __construct(
        private GradeValidationService $gradeValidationService
    ) {}

    private function authorizeAdmin(Request $request): void
    {
        abort_unless(
            $request->user()?->role === 'ADMIN',
            403,
            'Only administrators can manage grade validations.'
        );
    }

    public function index(Request $request)
    {
        $this->authorizeAdmin($request);

        $validations = GradeValidation::with([
            'assessment',
            'submittedBy',
            'validatedBy',
        ])
            ->orderByDesc('created_at')
            ->paginate(15);

        return response()->json($validations);
    }

    public function store(StoreGradeValidationRequest $request)
    {
        $this->authorizeAdmin($request);

        $validation = $this->gradeValidationService->submitValidation(
            $request->validated(),
            $request->user()->id
        );

        $validation->load([
            'assessment',
            'submittedBy',
            'validatedBy',
        ]);

        return response()->json([
            'message' => 'Grade validation submitted successfully.',
            'data' => $validation,
        ], 201);
    }

    public function show(Request $request, GradeValidation $grade_validation)
    {
        $this->authorizeAdmin($request);

        $grade_validation->load([
            'assessment',
            'submittedBy',
            'validatedBy',
        ]);

        return response()->json([
            'data' => $grade_validation,
        ]);
    }

    public function update(
        UpdateGradeValidationRequest $request,
        GradeValidation $grade_validation
    ) {
        $this->authorizeAdmin($request);

        $validation = $this->gradeValidationService->reviewValidation(
            $grade_validation,
            $request->validated(),
            $request->user()->id
        );

        $validation->load([
            'assessment',
            'submittedBy',
            'validatedBy',
        ]);

        return response()->json([
            'message' => 'Grade validation reviewed successfully.',
            'data' => $validation,
        ]);
    }
}

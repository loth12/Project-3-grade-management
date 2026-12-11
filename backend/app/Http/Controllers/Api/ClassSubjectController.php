<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreClassSubjectRequest;
use App\Http\Requests\UpdateClassSubjectRequest;
use App\Models\ClassSubject;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClassSubjectController extends Controller
{
    /**
     * Ensure that only administrators can manage class subjects.
     */
    private function authorizeAdmin(Request $request): void
    {
        abort_unless(
            $request->user()?->role === 'ADMIN',
            403,
            'Only administrators can manage class subjects.'
        );
    }

    /**
     * Display all class-subject associations.
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        $classSubjects = ClassSubject::query()
            ->with(['schoolClass', 'subject'])
            ->orderBy('class_id')
            ->orderBy('subject_id')
            ->paginate(15);

        return response()->json($classSubjects);
    }

    /**
     * Store a newly created class-subject association.
     */
    public function store(StoreClassSubjectRequest $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        $classSubject = ClassSubject::create($request->validated());

        $classSubject->load(['schoolClass', 'subject']);

        return response()->json([
            'message' => 'Class-subject association created successfully.',
            'class_subject' => $classSubject,
        ], 201);
    }

    /**
     * Display the specified class-subject association.
     */
    public function show(
        Request $request,
        ClassSubject $class_subject
    ): JsonResponse {
        $this->authorizeAdmin($request);

        $class_subject->load([
            'schoolClass',
            'subject',
            'teacherAssignments',
            'assessments',
        ]);

        return response()->json([
            'class_subject' => $class_subject,
        ], 200);
    }

    /**
     * Update the specified class-subject association.
     */
    public function update(
        UpdateClassSubjectRequest $request,
        ClassSubject $class_subject
    ): JsonResponse {
        $this->authorizeAdmin($request);

        $class_subject->update($request->validated());

        $class_subject->refresh()->load([
            'schoolClass',
            'subject',
        ]);

        return response()->json([
            'message' => 'Class-subject association updated successfully.',
            'class_subject' => $class_subject,
        ], 200);
    }

    /**
     * Remove the specified class-subject association.
     */
    public function destroy(
        Request $request,
        ClassSubject $class_subject
    ): JsonResponse {
        $this->authorizeAdmin($request);

        if (
            $class_subject->teacherAssignments()->exists() ||
            $class_subject->assessments()->exists() ||
            $class_subject->deliberationResults()->exists()
        ) {
            return response()->json([
                'message' => 'This class-subject association cannot be deleted because it is referenced by teacher assignments, assessments, or deliberation results.',
            ], 409);
        }

        $class_subject->delete();

        return response()->json([
            'message' => 'Class-subject association deleted successfully.',
        ], 200);
    }
}

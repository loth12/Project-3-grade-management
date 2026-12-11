<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSubjectRequest;
use App\Http\Requests\UpdateSubjectRequest;
use App\Models\Subject;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubjectController extends Controller
{
    /**
     * Ensure that only administrators can manage subjects.
     */
    private function authorizeAdmin(Request $request): void
    {
        abort_unless(
            $request->user()?->role === 'ADMIN',
            403,
            'Only administrators can manage subjects.'
        );
    }

    /**
     * Display a listing of subjects.
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        $subjects = Subject::query()
            ->orderBy('name')
            ->paginate(15);

        return response()->json($subjects);
    }

    /**
     * Store a newly created subject.
     */
    public function store(StoreSubjectRequest $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        $subject = Subject::create($request->validated());

        return response()->json([
            'message' => 'Subject created successfully.',
            'subject' => $subject,
        ], 201);
    }

    /**
     * Display the specified subject.
     */
    public function show(
        Request $request,
        Subject $subject
    ): JsonResponse {
        $this->authorizeAdmin($request);

        return response()->json([
            'subject' => $subject,
        ], 200);
    }

    /**
     * Update the specified subject.
     */
    public function update(
        UpdateSubjectRequest $request,
        Subject $subject
    ): JsonResponse {
        $this->authorizeAdmin($request);

        $subject->update($request->validated());

        return response()->json([
            'message' => 'Subject updated successfully.',
            'subject' => $subject->refresh(),
        ], 200);
    }

    /**
     * Remove the specified subject.
     */
    public function destroy(
        Request $request,
        Subject $subject
    ): JsonResponse {
        $this->authorizeAdmin($request);

        // Prevent deletion if the subject is assigned to classes
        // or already appears in report cards.
        if (
            $subject->classSubjects()->exists() ||
            $subject->reportCardItems()->exists()
        ) {
            return response()->json([
                'message' => 'This subject cannot be deleted because it is associated with class subjects or report card items.',
            ], 409);
        }

        $subject->delete();

        return response()->json([
            'message' => 'Subject deleted successfully.',
        ], 200);
    }
}

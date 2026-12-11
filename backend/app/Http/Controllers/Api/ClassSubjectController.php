<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreClassSubjectRequest;
use App\Http\Requests\UpdateClassSubjectRequest;
use App\Models\ClassSubject;
use Illuminate\Http\JsonResponse;

class ClassSubjectController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(
            ClassSubject::with(['schoolClass', 'subject'])->get()
        );
    }

    public function store(StoreClassSubjectRequest $request): JsonResponse
    {
        $classSubject = ClassSubject::create($request->validated());

        return response()->json(
            $classSubject->load(['schoolClass', 'subject']),
            201
        );
    }

    public function show(ClassSubject $classSubject): JsonResponse
    {
        return response()->json(
            $classSubject->load(['schoolClass', 'subject'])
        );
    }

    public function update(
        UpdateClassSubjectRequest $request,
        ClassSubject $classSubject
    ): JsonResponse {
        $classSubject->update($request->validated());

        return response()->json(
            $classSubject->load(['schoolClass', 'subject'])
        );
    }

    public function destroy(ClassSubject $classSubject): JsonResponse
    {
        $classSubject->delete();

        return response()->json(null, 204);
    }
}s
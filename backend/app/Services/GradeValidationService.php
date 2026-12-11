<?php

namespace App\Services;

use App\Models\GradeValidation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GradeValidationService
{
    /**
     * Submit a grade validation request.
     */
    public function submitValidation(
        array $data,
        int $submittedBy
    ): GradeValidation {
        return DB::transaction(function () use ($data, $submittedBy) {
            return GradeValidation::create([
                'assessment_id' => $data['assessment_id'],
                'submitted_by' => $submittedBy,
                'status' => 'PENDING',
                'comments' => $data['comments'] ?? null,
                'validated_by' => null,
                'validated_at' => null,
            ]);
        });
    }

    /**
     * Review a pending grade validation request.
     */
    public function reviewValidation(
        GradeValidation $validation,
        array $data,
        int $reviewerId
    ): GradeValidation {
        return DB::transaction(function () use (
            $validation,
            $data,
            $reviewerId
        ) {
            // Lock the record to prevent simultaneous reviews.
            $validation = GradeValidation::query()
                ->lockForUpdate()
                ->findOrFail($validation->id);

            if ($validation->status !== 'PENDING') {
                throw ValidationException::withMessages([
                    'status' => [
                        'This grade validation has already been reviewed.',
                    ],
                ]);
            }

            if ($validation->submitted_by === $reviewerId) {
                throw ValidationException::withMessages([
                    'status' => [
                        'You cannot review your own grade validation request.',
                    ],
                ]);
            }

            $validation->status = $data['status'];

            if (array_key_exists('comments', $data)) {
                $validation->comments = $data['comments'];
            }

            $validation->validated_by = $reviewerId;
            $validation->validated_at = now();

            $validation->save();

            return $validation;
        });
    }
}

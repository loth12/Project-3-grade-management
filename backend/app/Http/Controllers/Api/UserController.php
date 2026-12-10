<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(
        private UserService $userService
    ) {}

    /**
     * Display all user accounts.
     * Administrator access only.
     */
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->role === 'ADMIN', 403);

        $users = User::query()
            ->select([
                'id',
                'name',
                'email',
                'role',
                'account_status',
                'is_active',
                'created_at',
            ])
            ->latest()
            ->paginate(20);

        return response()->json($users);
    }

    /**
     * Display a specific user account.
     * Administrators or the account owner.
     */
    public function show(Request $request, User $user): JsonResponse
    {
        abort_unless(
            $request->user()->role === 'ADMIN'
                || $request->user()->id === $user->id,
            403
        );

        return response()->json([
            'user' => $user->only([
                'id',
                'name',
                'email',
                'role',
                'account_status',
                'is_active',
            ]),
        ]);
    }

    /**
     * Update a user account.
     */
    public function update(
        UpdateUserRequest $request,
        User $user
    ): JsonResponse {
        $updatedUser = $this->userService->update(
            $user,
            $request->validated(),
            $request->user()
        );

        return response()->json([
            'message' => 'User account updated successfully.',
            'user' => $updatedUser->only([
                'id',
                'name',
                'email',
                'role',
                'account_status',
                'is_active',
            ]),
        ]);
    }
}

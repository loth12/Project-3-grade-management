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
            ->with([
                'student:id,user_id',
                'teacher:id,user_id',
                'guardian:id,user_id',
            ])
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

        $users->getCollection()->transform(fn (User $user) => $this->userPayload($user));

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

        $user->load(['student:id,user_id', 'teacher:id,user_id', 'guardian:id,user_id']);

        return response()->json(['user' => $this->userPayload($user)]);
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

        $updatedUser->load(['student:id,user_id', 'teacher:id,user_id', 'guardian:id,user_id']);

        return response()->json([
            'message' => 'User account updated successfully.',
            'user' => $this->userPayload($updatedUser),
        ]);
    }

    /** Return the account with its role-linked profile identifier for administrators. */
    private function userPayload(User $user): array
    {
        $profile = match ($user->role) {
            User::ROLE_STUDENT => $user->student,
            User::ROLE_TEACHER => $user->teacher,
            User::ROLE_GUARDIAN => $user->guardian,
            default => null,
        };

        return array_merge($user->only([
            'id',
            'name',
            'email',
            'role',
            'account_status',
            'is_active',
        ]), [
            'profile_id' => $profile?->id,
        ]);
    }
}

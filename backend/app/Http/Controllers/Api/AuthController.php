<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterUserRequest;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function __construct(
        private UserService $userService
    ) {}

    /**
     * Register a new user account.
     */
    public function register(RegisterUserRequest $request): JsonResponse
    {
        // Create the account through the UserService.
        $user = $this->userService->register($request->validated());

        // Return confirmation that the account is awaiting approval.
        return response()->json([
            'message' => 'Registration successful. Your account is awaiting administrator approval.',
            'user' => $user->only([
                'id',
                'name',
                'email',
                'account_status',
            ]),
        ], 201);
    }

    /**
     * Authenticate a user and generate an API token.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        // Retrieve only the data that passed validation.
        $credentials = $request->validated();

        // Find the user whose email matches the submitted email.
        $user = User::where('email', $credentials['email'])->first();

        // Reject login if the user does not exist or the password is incorrect.
        if (
            $user === null ||
            !Hash::check($credentials['password'], $user->password)
        ) {
            return response()->json([
                'message' => 'Invalid credentials.',
            ], 401);
        }

        // Reject accounts that have not been approved by an administrator.
        if ($user->account_status !== 'APPROVED') {
            return response()->json([
                'message' => 'Your account has not been approved.',
                'account_status' => $user->account_status,
            ], 403);
        }

        // Reject accounts that have been deactivated.
        if (!$user->is_active) {
            return response()->json([
                'message' => 'Your account has been deactivated.',
            ], 403);
        }

        // Generate a Sanctum API token for the authenticated user.
        $token = $user->createToken('sgms-web');

        // Extract the plain-text token to send to the frontend.
        $plainTextToken = $token->plainTextToken;

        // Return the token and authenticated user information.
        return response()->json([
            'message' => 'Login successful.',
            'token' => $plainTextToken,
            'user' => $user->only([
                'id',
                'name',
                'email',
                'role',
                'account_status',
            ]),
        ], 200);
    }

    /**
     * Revoke the API token used for the current request.
     */
    public function logout(Request $request): JsonResponse
    {
        // Retrieve the authenticated user's current access token.
        $token = $request->user()->currentAccessToken();

        // Delete the token to prevent it from being used again.
        if ($token !== null) {
            $token->delete();
        }

        // Confirm that logout was successful.
        return response()->json([
            'message' => 'Logout successful.',
        ], 200);
    }

    /**
     * Return information about the authenticated user.
     */
    public function user(Request $request): JsonResponse
    {
        // Retrieve the currently authenticated user.
        $user = $request->user();

        // Return the user's information, including their assigned role.
        return response()->json([
            'user' => $user->only([
                'id',
                'name',
                'email',
                'role',
                'account_status',
            ]),
        ], 200);
    }
}

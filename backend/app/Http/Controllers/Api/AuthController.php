<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Authenticate a user and generate an API token.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        // Retrieve only the data that passed validation.
        $credentials = $request->validated();

        // Find the user whose email matches the submitted email.
        $user = User::where('email', $credentials['email'])->first();

        // Reject the login if the user does not exist,
        // the account is inactive, or the password is incorrect.
        if (
            $user === null ||
            !$user->is_active ||
            !Hash::check($credentials['password'], $user->password)
        ) {
            return response()->json([
                'message' => 'Invalid credentials.',
            ], 401);
        }

        // Generate a Sanctum API token for the authenticated user.
        $token = $user->createToken('sgms-web');

        // Extract the plain-text token to send to the frontend.
        $plainTextToken = $token->plainTextToken;

        // Return the token and basic user information.
        return response()->json([
            'message' => 'Login successful.',
            'token' => $plainTextToken,
            'user' => $user->only(['id', 'name', 'email']),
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
        $token->delete();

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

        // Return only the user's basic information.
        return response()->json([
            'user' => $user->only(['id', 'name', 'email']),
        ], 200);
    }
}
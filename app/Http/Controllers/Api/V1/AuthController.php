<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\RegisterCustomer;
use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(RegisterRequest $request, RegisterCustomer $register)
    {
        [$user, $workspace] = $register->handle($request->validated());

        $token = $user->createToken('socialboost-mobile')->plainTextToken;

        return response()->json([
            'verification_required' => true,
            'user' => $user,
            'workspace' => $workspace,
            'subscription' => $workspace->currentSubscription,
            'pending_subscription' => $workspace->pendingSubscription,
            'token' => $token,
            'token_type' => 'Bearer',
        ], 201)->header('Cache-Control', 'no-store');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = str_contains($data['email'], '@') ? User::where('email', $data['email'])->first() : User::where('username', strtolower($data['email']))->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => ['The supplied credentials are incorrect.']]);
        }

        if (! $user->isActive()) {
            return response()->json(['message' => 'This account is inactive.'], 403);
        }

        return response()->json([
            'user' => $user,
            'verification_required' => $user->needsVerification(),
            'token' => $user->createToken($data['device_name'] ?? 'socialboost-mobile')->plainTextToken,
            'token_type' => 'Bearer',
        ])->header('Cache-Control', 'no-store');
    }

    public function status(Request $request)
    {
        return response()->json([
            'user' => $request->user(),
            'verification_required' => $request->user()->needsVerification(),
        ])->header('Cache-Control', 'no-store');
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Logged out successfully.']);
    }
}

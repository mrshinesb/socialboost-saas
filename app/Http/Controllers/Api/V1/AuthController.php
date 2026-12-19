<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required','string','max:120'],
            'email' => ['required','email','max:255','unique:users,email'],
            'password' => ['required','string','min:10','confirmed'],
            'workspace_name' => ['required','string','max:120'],
        ]);

        [$user, $workspace] = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'status' => 'active',
            ]);

            $base = Str::slug($data['workspace_name']) ?: 'workspace';
            $slug = $base.'-'.Str::lower(Str::random(6));

            $workspace = Workspace::create([
                'owner_id' => $user->id,
                'name' => $data['workspace_name'],
                'slug' => $slug,
                'status' => 'active',
            ]);

            $workspace->members()->attach($user->id, ['role' => 'owner', 'status' => 'active']);

            return [$user, $workspace];
        });

        $token = $user->createToken('socialboost-mobile')->plainTextToken;

        return response()->json([
            'user' => $user,
            'workspace' => $workspace,
            'token' => $token,
            'token_type' => 'Bearer',
        ], 201);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required','email'],
            'password' => ['required','string'],
            'device_name' => ['nullable','string','max:100'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (!$user || !Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => ['The supplied credentials are incorrect.']]);
        }

        if (!$user->isActive()) {
            return response()->json(['message' => 'This account is inactive.'], 403);
        }

        return response()->json([
            'user' => $user,
            'token' => $user->createToken($data['device_name'] ?? 'socialboost-mobile')->plainTextToken,
            'token_type' => 'Bearer',
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();
        return response()->json(['message' => 'Logged out successfully.']);
    }
}

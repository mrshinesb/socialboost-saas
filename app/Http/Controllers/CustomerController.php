<?php

namespace App\Http\Controllers;

use App\Actions\RegisterCustomer;
use App\Http\Requests\RegisterRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class CustomerController extends Controller
{
    public function register(RegisterRequest $request, RegisterCustomer $register)
    {
        [$user] = $register->handle($request->validated());
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials + ['status' => 'active'], $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => 'Check your email and password and try again.']);
        }

        $request->session()->regenerate();

        return redirect()->route($request->user()->isAdmin() ? 'admin.dashboard' : 'dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function storeDraft(Request $request, int $workspace)
    {
        $user = $request->user();
        abort_if($user->isAdmin(), 403);
        $workspace = $user->activeWorkspaces()->wherePivotIn('role', ['owner', 'admin'])->findOrFail($workspace);
        $data = $request->validate(['caption' => ['required', 'string', 'max:5000']]);
        $workspace->posts()->create([
            'created_by' => $user->id,
            'caption' => $data['caption'],
            'status' => 'draft',
        ]);

        return redirect()->route('dashboard', ['workspace_id' => $workspace->id])->with('saved', true);
    }
}

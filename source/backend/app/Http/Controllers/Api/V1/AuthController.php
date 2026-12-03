<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController
{
    public function register(RegisterRequest $request)
    {
        $this->requireGuestSession($request);
        try {
            $user = User::create($request->safe()->only(['name', 'email', 'password']))->fresh();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Email đã được sử dụng.']);
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return (new UserResource($user))->response()->setStatusCode(201);
    }

    public function login(LoginRequest $request): UserResource
    {
        $this->requireGuestSession($request);
        if (! Auth::guard('web')->attempt($request->validated())) {
            throw ValidationException::withMessages(['email' => 'Email hoặc mật khẩu không chính xác.']);
        }

        $request->session()->regenerate();

        return new UserResource($request->user('web'));
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['data' => null]);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    private function requireGuestSession(Request $request): void
    {
        abort_unless($request->hasSession() && Auth::guard('web')->guest(), 403);
    }
}

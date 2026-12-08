<?php

namespace Src\Auth\Infrastructure\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Src\Auth\Infrastructure\Http\Requests\IssueTokenRequest;
use Src\Shared\Infrastructure\Http\Responses\ApiError;

/**
 * Exchanges an email and a password for a Sanctum bearer token (brief 4.3).
 */
class TokenController
{
    public function store(IssueTokenRequest $request): JsonResponse
    {
        $user = User::where('email', $request->validated('email'))->first();

        // Same answer for an unknown email and a wrong password, so the API does not
        // reveal which emails exist.
        if (! $user || ! Hash::check($request->validated('password'), $user->password)) {
            return ApiError::response(401, 'no_autenticado', __('api.errors.invalid_credentials'));
        }

        $token = $user->createToken('api');

        return response()->json([
            'token' => $token->plainTextToken,
            'tipo' => 'Bearer',
            'rol' => $user->role->value,
        ], 201);
    }
}

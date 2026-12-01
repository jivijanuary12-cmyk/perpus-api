<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;

class AuthController extends Controller
{
 public function register(RegisterRequest $request): JsonResponse
{
    $user = User::create($request->validated()); // password di-hash oleh cast
    $token = $user->createToken('api-token')->plainTextToken;

    return response()->json([
        'message' => 'Registrasi berhasil',
        'token' => $token,
        'token_type' => 'Bearer',
        'user' => new UserResource($user),
    ], 201);
}

#[OA\Post(
    path: '/api/login',
    operationId: 'authLogin',
    summary: 'Login pengguna',
    description: 'Masuk menggunakan email dan password untuk memperoleh token Sanctum.',
    tags: ['Auth'],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['email', 'password'],
            properties: [
                new OA\Property(property: 'email', type: 'string', format: 'email', example: 'admin@example.com'),
                new OA\Property(property: 'password', type: 'string', format: 'password', example: 'password'),
                new OA\Property(property: 'device_name', type: 'string', nullable: true, example: 'swagger'),
            ]
        )
    ),
    responses: [
        new OA\Response(
            response: 200,
            description: 'Login berhasil',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string', example: 'Login berhasil'),
                new OA\Property(property: 'token', type: 'string'),
                new OA\Property(property: 'token_type', type: 'string', example: 'Bearer'),
                new OA\Property(property: 'user', type: 'object', properties: [
                    new OA\Property(property: 'id', type: 'integer'),
                    new OA\Property(property: 'name', type: 'string'),
                    new OA\Property(property: 'email', type: 'string', format: 'email'),
                    new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
                ]),
            ])
        ),
        new OA\Response(
            response: 422,
            description: 'Email atau password salah atau validasi gagal',
            content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')
        ),
        new OA\Response(response: 429, description: 'Terlalu banyak percobaan login'),
    ]
)]
public function login(LoginRequest $request): JsonResponse
{
    $user = User::where('email', $request->input('email'))->first();

    if (! $user || ! Hash::check($request->input('password'), $user->password)) {
        throw ValidationException::withMessages([
            'email' => ['Email atau password salah.'],
        ]);
    }

    $token = $user->createToken($request->input('device_name') ?: 'api-token')->plainTextToken;

    return response()->json([
        'message' => 'Login berhasil',
        'token' => $token,
        'token_type' => 'Bearer',
        'user' => new UserResource($user),
    ]);
}

public function me(Request $request): UserResource
{
    return new UserResource($request->user());
}

public function logout(Request $request): JsonResponse
{
    $request->user()->currentAccessToken()->delete();

    return response()->json(['message' => 'Logout berhasil']);
}
   
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Services\UserService;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function __construct(protected UserService $userService)
    {
        $this->userService = $userService;
    }

    /*
    * Login User
    */
    public function Login(Request $request): JsonResponse
    {
        $validate = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string'
        ]);

        $user = $this->userService->getUser(null, [
            "column" => "email",
            "value" => $validate['email']
        ]);

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'User tidak ditemukan'
            ], 404);
        }

        if (!Hash::check($validate['password'], $user->password)) {
            return response()->json([
                'status' => false,
                'message' => 'Email atau password salah.'
            ], 401);
        }

        return response()->json([
            "status" => true,
            "message" => "Login berhasil.",
            "data" => [
                "token" => $user->createToken("{$user->email}-token")->plainTextToken,
                "user" => $user
            ]
        ]);
    }

    /*
    * Logout User
    */
    public function Logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'status' => true,
            "message" => "Logout berhasil"
        ]);
    }
}

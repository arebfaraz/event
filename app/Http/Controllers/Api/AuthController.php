<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;
use App\Http\Controllers\Controller;

class AuthController extends Controller
{
    /**
     * Register a new user
     */
    public function register(Request $r)
    {
        $data = $r->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|min:6',
            'phone'    => 'nullable|string|max:20',
        ]);

        $data['password'] = Hash::make($data['password']);
        $user = User::create($data);

        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'status'  => 'success',
            'message' => 'User registered successfully.',
            'data'    => [
                'user'  => $user,
                'token' => $token,
            ],
        ], Response::HTTP_CREATED);
    }

    /**
     * Login existing user
     */
    public function login(Request $r)
    {
        $r->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $r->email)->first();

        if (!$user || !Hash::check($r->password, $user->password)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Invalid credentials. Please check your email or password.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'status'  => 'success',
            'message' => 'Login successful.',
            'data'    => [
                'user'  => $user,
                'token' => $token,
            ],
        ], Response::HTTP_OK);
    }

    /**
     * Logout user (revoke token)
     */
    public function logout(Request $r)
    {
        $r->user()->currentAccessToken()->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'You have been logged out successfully.',
        ], Response::HTTP_OK);
    }

    /**
     * Get current logged-in user
     */
    public function me(Request $r)
    {
        return response()->json([
            'status'  => 'success',
            'message' => 'Authenticated user profile retrieved.',
            'data'    => $r->user(),
        ], Response::HTTP_OK);
    }
}
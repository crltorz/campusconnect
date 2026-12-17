<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponseTrait;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AdminController extends Controller
{
    use ApiResponseTrait;

    public function createUser(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'student_id' => ['nullable', 'string', 'max:20'],
            'role' => ['required', 'in:student,faculty,admin'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'student_id' => $validated['student_id'] ?? null,
            'role' => $validated['role'],
        ]);

        return $this->successResponse([
            'user' => $user->only(['id', 'name', 'email', 'student_id', 'role', 'created_at']),
        ], 'User account created successfully.', 201);
    }

    public function updateStudent(Request $request, string $student): JsonResponse
    {
        if ($request->user()?->role !== 'admin') {
            return $this->errorResponse('Only admins can update student accounts.', 403);
        }

        $studentUser = User::where('role', 'student')->find($student);

        if ($studentUser === null) {
            return $this->notFoundResponse('Student');
        }

        $studentUser->update($request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]));

        return $this->successResponse($studentUser, 'Student name updated successfully.');
    }
}
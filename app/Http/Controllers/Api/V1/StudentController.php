<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponseTrait;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StudentController extends Controller
{
    use ApiResponseTrait;

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);
        $search = trim($validated['search'] ?? '');

        $students = User::query()
            ->where('role', 'student')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('course', 'like', "%{$search}%")
                        ->orWhere('student_id', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('id')
            ->paginate($validated['per_page'] ?? 10);

        return $this->successResponse([
            'students' => $students->getCollection()
                ->map(fn (User $student): array => $this->studentData($student))
                ->all(),
            'current_page' => $students->currentPage(),
            'last_page' => $students->lastPage(),
            'per_page' => $students->perPage(),
            'total' => $students->total(),
        ], 'Students retrieved successfully.');
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'course' => ['required', 'string', 'max:100'],
            'year_level' => ['required', 'integer', 'min:1', 'max:5'],
            'student_number' => ['nullable', 'string', 'max:20', 'unique:users,student_id'],
        ]);

        $student = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'course' => $validated['course'],
            'year_level' => $validated['year_level'],
            'student_id' => $validated['student_number'] ?? null,
            'role' => 'student',
        ]);

        return $this->successResponse([
            'student' => $this->studentData($student),
        ], 'Student account created successfully.', 201);
    }

    public function show(string $student): JsonResponse
    {
        $student = User::where('role', 'student')->find($student);

        if ($student === null) {
            return $this->notFoundResponse('Student');
        }

        return $this->successResponse([
            'student' => $this->studentData($student),
        ], 'Student retrieved successfully.');
    }

    public function update(Request $request, string $student): JsonResponse
    {
        $studentUser = User::where('role', 'student')->find($student);

        if ($studentUser === null) {
            return $this->notFoundResponse('Student');
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => [
                'sometimes',
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($studentUser->id),
            ],
            'course' => ['sometimes', 'required', 'string', 'max:100'],
            'year_level' => ['sometimes', 'required', 'integer', 'min:1', 'max:5'],
            'student_number' => [
                'sometimes',
                'nullable',
                'string',
                'max:20',
                Rule::unique('users', 'student_id')->ignore($studentUser->id),
            ],
        ]);

        if ($validated === []) {
            return $this->errorResponse('At least one student field must be provided.', 422);
        }

        if (array_key_exists('student_number', $validated)) {
            $validated['student_id'] = $validated['student_number'];
            unset($validated['student_number']);
        }

        $studentUser->update($validated);

        return $this->successResponse([
            'student' => $this->studentData($studentUser->fresh()),
        ], 'Student account updated successfully.');
    }

    public function destroy(string $student): JsonResponse
    {
        $student = User::where('role', 'student')->find($student);

        if ($student === null) {
            return $this->notFoundResponse('Student');
        }

        $student->delete();

        return response()->json(null, 204);
    }

    private function studentData(User $student): array
    {
        return [
            'id' => $student->id,
            'name' => $student->name,
            'email' => $student->email,
            'role' => $student->role,
            'student_id' => $student->student_id,
            'student_number' => $student->student_id,
            'course' => $student->course,
            'year_level' => $student->year_level,
            'created_at' => $student->created_at?->toIso8601String(),
            'updated_at' => $student->updated_at?->toIso8601String(),
        ];
    }
}

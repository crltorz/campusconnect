<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponseTrait;
use App\Models\Grade;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GradeController extends Controller
{
    use ApiResponseTrait;

    private function userId(Request $request): ?int
    {
        return $request->user()?->id
            ?? User::where('role', 'student')->value('id')
            ?? User::query()->value('id');
    }

    public function index(Request $request): JsonResponse
    {
        $grades = Grade::where('user_id', $this->userId($request))->orderBy('subject_code')->get();
        return $this->successResponse($grades, 'Grades retrieved successfully.');
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $grade = Grade::where('user_id', $this->userId($request))->find($id);
        return $grade ? $this->successResponse($grade, 'Grade retrieved successfully.') : $this->notFoundResponse('Grade');
    }
}

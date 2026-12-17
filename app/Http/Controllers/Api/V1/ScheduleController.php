<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponseTrait;
use App\Models\Schedule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ScheduleController extends Controller
{
    use ApiResponseTrait;

    public function index(Request $request): JsonResponse
    {
        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
        $validated = $request->validate([
            'day' => ['sometimes', 'string', Rule::in($days)],
        ]);
        $user = $request->user();
        $scheduleQuery = Schedule::where('user_id', $user->id)->currentSemester();

        if (isset($validated['day'])) {
            $scheduleQuery->where('day', $validated['day']);
        }

        $schedule = $scheduleQuery->orderByRaw(
            "CASE day WHEN 'Monday' THEN 1 WHEN 'Tuesday' THEN 2 WHEN 'Wednesday' THEN 3 WHEN 'Thursday' THEN 4 WHEN 'Friday' THEN 5 WHEN 'Saturday' THEN 6 WHEN 'Sunday' THEN 7 ELSE 8 END"
        )->orderBy('time_start')->get();
        $grouped = $schedule->groupBy('day');
        $uniqueSubjects = $schedule->unique('subject_code');
        $weeklySchedule = collect($days)->map(fn (string $day): array => [
            'day' => $day,
            'classes' => $grouped->get($day, collect())->values(),
        ]);

        return $this->successResponse([
            'student' => [
                'id' => $user->id,
                'name' => $user->name,
                'student_id' => $user->student_id,
            ],
            'weekly_schedule' => $weeklySchedule,
            'summary' => [
                'total_subjects' => $uniqueSubjects->count(),
                'total_units' => $uniqueSubjects->sum('units'),
                'school_year' => '2025-2026',
                'semester' => '1st',
            ],
        ], 'Schedule retrieved successfully.');
    }
}

<?php

namespace Database\Seeders;

use App\Models\Schedule;
use App\Models\User;
use Illuminate\Database\Seeder;

class ScheduleSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::where('email', config('app.admin_email'))->first();
        if (! $user) {
            return;
        }

        $schedules = [
            ['subject_code' => 'CS 411', 'subject_name' => 'Mobile Computing', 'day' => 'Monday', 'time_start' => '10:00:00', 'time_end' => '11:30:00', 'room' => 'Lab 2'],
            ['subject_code' => 'CS 411', 'subject_name' => 'Mobile Computing', 'day' => 'Wednesday', 'time_start' => '10:00:00', 'time_end' => '11:30:00', 'room' => 'Lab 2'],
            ['subject_code' => 'CS 499', 'subject_name' => 'Capstone Project', 'day' => 'Tuesday', 'time_start' => '13:00:00', 'time_end' => '15:00:00', 'room' => 'Consultation Room B'],
        ];

        foreach ($schedules as $schedule) {
            Schedule::updateOrCreate(
                ['user_id' => $user->id, 'subject_code' => $schedule['subject_code'], 'day' => $schedule['day']],
                $schedule + ['semester' => '1st', 'school_year' => '2025-2026', 'units' => 3]
            );
        }
    }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Schedule;
use App\Models\User;

class ScheduleSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::where('email', 'admin@university.edu')->first();
        if (!$user) return;

        // Mobile Computing on Monday
        Schedule::create([
            'user_id' => $user->id,
            'course_code' => 'CS 411',
            'subject_name' => 'Mobile Computing',
            'room' => 'Lab 2',
            'day' => 'Monday',
            'start_time' => '10:00:00',
            'end_time' => '11:30:00',
        ]);

        // Mobile Computing on Wednesday
        Schedule::create([
            'user_id' => $user->id,
            'course_code' => 'CS 411',
            'subject_name' => 'Mobile Computing',
            'room' => 'Lab 2',
            'day' => 'Wednesday',
            'start_time' => '10:00:00',
            'end_time' => '11:30:00',
        ]);

        // Capstone on Tuesday
        Schedule::create([
            'user_id' => $user->id,
            'course_code' => 'CS 499',
            'subject_name' => 'Capstone Project',
            'room' => 'Consultation Room B',
            'day' => 'Tuesday',
            'start_time' => '13:00:00',
            'end_time' => '15:00:00',
        ]);
    }
}
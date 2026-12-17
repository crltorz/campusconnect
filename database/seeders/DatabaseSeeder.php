<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Event;
use App\Models\Grade;
use App\Models\Notification;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $adminPassword = config('app.admin_password');
        if (filled($adminPassword)) {
            User::firstOrCreate(
                ['email' => config('app.admin_email')],
                ['name' => 'CampusConnect Admin', 'password' => Hash::make($adminPassword), 'role' => 'admin']
            );
        }

        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $student = User::firstOrCreate(
            ['email' => 'student@university.edu'],
            ['name' => 'Juan dela Cruz', 'password' => Hash::make('password123'), 'student_id' => '2021-00123', 'role' => 'student']
        );
        $faculty = User::firstOrCreate(
            ['email' => 'msantos@university.edu'],
            ['name' => 'Maria Santos', 'password' => Hash::make('faculty@2025'), 'role' => 'faculty']
        );

        $announcements = [
            ['title' => 'Enrollment for Second Semester Now Open', 'body' => 'Students may now enroll for the second semester via the student portal.', 'category' => 'Academic', 'priority' => 'high', 'is_pinned' => true],
            ['title' => 'Campus WiFi Maintenance', 'body' => 'Campus WiFi maintenance is scheduled for August 10 from 12 AM to 4 AM.', 'category' => 'IT Services', 'priority' => 'medium'],
            ['title' => 'Foundation Week Activities', 'body' => 'Join us for a week of activities celebrating our university foundation.', 'category' => 'Events', 'priority' => 'medium'],
            ['title' => 'Library Hours During Finals Week', 'body' => 'The library will remain open until 10 PM during finals week.', 'category' => 'Student Services', 'priority' => 'medium'],
            ['title' => 'Scholarship Application Deadline', 'body' => 'Submit scholarship applications to the Office of Student Services before the published deadline.', 'category' => 'Student Services', 'priority' => 'high'],
        ];
        foreach ($announcements as $announcement) {
            Announcement::firstOrCreate(['title' => $announcement['title']], $announcement + ['user_id' => $faculty->id]);
        }

        $eventDate = now()->addDays(7);
        Event::updateOrCreate(['title' => 'Campus Technology Summit'], [
            'user_id' => $faculty->id,
            'description' => 'A day of talks and workshops about emerging campus technology.',
            'location' => 'Innovation Hall',
            'date' => $eventDate->toDateString(),
            'time_start' => '09:00:00',
            'time_end' => '13:00:00',
            'category' => 'Academic',
            'status' => 'upcoming',
            'is_free' => true,
            'starts_at' => $eventDate->copy()->setTime(9, 0),
            'ends_at' => $eventDate->copy()->setTime(13, 0),
            'capacity' => 100,
        ]);

        Schedule::updateOrCreate(['user_id' => $student->id, 'subject_code' => 'IT101'], [
            'subject_name' => 'Mobile Computing', 'day' => 'Monday', 'time_start' => '08:00', 'time_end' => '10:00', 'room' => 'Lab 2', 'semester' => '1st', 'school_year' => '2025-2026', 'units' => 3,
        ]);
        Notification::firstOrCreate(['user_id' => $student->id, 'title' => 'Welcome to CampusConnect'], [
            'message' => 'Your CampusConnect account is ready.', 'type' => 'success',
        ]);

        $grades = [
            ['subject_code' => 'IT101', 'subject_name' => 'Mobile Computing', 'midterm_grade' => 88.50, 'final_grade' => 91.00, 'remarks' => 'passed'],
            ['subject_code' => 'DB201', 'subject_name' => 'Database Systems', 'midterm_grade' => 90.00, 'final_grade' => 89.50, 'remarks' => 'passed'],
            ['subject_code' => 'WD202', 'subject_name' => 'Web Development', 'midterm_grade' => 85.00, 'final_grade' => 87.00, 'remarks' => 'passed'],
            ['subject_code' => 'CS301', 'subject_name' => 'Data Structures', 'midterm_grade' => 78.00, 'final_grade' => 80.00, 'remarks' => 'passed'],
            ['subject_code' => 'AI401', 'subject_name' => 'Introduction to AI', 'midterm_grade' => 92.00, 'final_grade' => 94.00, 'remarks' => 'passed'],
        ];
        foreach ($grades as $grade) {
            Grade::firstOrCreate(['user_id' => $student->id, 'subject_code' => $grade['subject_code']], $grade + ['semester' => '1st', 'school_year' => '2025-2026']);
        }
    }
}

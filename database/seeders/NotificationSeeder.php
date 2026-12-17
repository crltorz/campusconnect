<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Notification;
use App\Models\User;

class NotificationSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed for Admin
        $admin = User::where('email', 'admin@university.edu')->first();
        if ($admin) {
            Notification::create([
                'user_id' => $admin->id,
                'title' => 'Document Approval',
                'message' => 'Your administrative data collection request has been approved by the Dean.',
            ]);
        }

        // 2. Seed for Student
        // This looks for the seeded student, or grabs any available student account if the email differs
        $student = User::where('email', 'student@university.edu')->first() ?? User::where('role', 'student')->first();

        if ($student) {
            Notification::create([
                'user_id' => $student->id,
                'title' => 'Event Reminder',
                'message' => 'Don\'t forget! The IT Symposium starts tomorrow at 8 AM.',
            ]);

            Notification::create([
                'user_id' => $student->id,
                'title' => 'Grade Update',
                'message' => 'Your midterm grade for Mobile Computing has been posted.',
            ]);
        }
    }
}
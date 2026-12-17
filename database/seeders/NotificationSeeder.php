<?php

namespace Database\Seeders;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Database\Seeder;

class NotificationSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', config('app.admin_email'))->first();
        if ($admin) {
            Notification::firstOrCreate(
                ['user_id' => $admin->id, 'title' => 'Document Approval'],
                ['message' => 'Your administrative data collection request has been approved by the Dean.']
            );
        }

        $student = User::where('email', 'student@university.edu')->first();

        if ($student) {
            Notification::firstOrCreate(
                ['user_id' => $student->id, 'title' => 'Event Reminder'],
                ['message' => 'Don\'t forget! The IT Symposium starts tomorrow at 8 AM.']
            );
            Notification::firstOrCreate(
                ['user_id' => $student->id, 'title' => 'Grade Update'],
                ['message' => 'Your midterm grade for Mobile Computing has been posted.']
            );
        }
    }
}

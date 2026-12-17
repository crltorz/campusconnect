<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Database\Seeder;

class AnnouncementSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = User::where('email', config('app.admin_email'))->first();
        if (! $admin) {
            return;
        }

        $announcements = [
            ['title' => 'Enrollment for Second Semester Now Open', 'body' => 'Students may now enroll for the second semester via the student portal.', 'category' => 'Academic', 'priority' => 'high', 'is_pinned' => true],
            ['title' => 'Campus WiFi Maintenance', 'body' => 'Campus WiFi maintenance is scheduled for August 10 from 12 AM to 4 AM.', 'category' => 'IT Services', 'priority' => 'medium'],
            ['title' => 'Foundation Week Activities', 'body' => 'Join us for a week of activities celebrating our university foundation.', 'category' => 'Events', 'priority' => 'medium'],
            ['title' => 'Library Hours During Finals Week', 'body' => 'The library will remain open until 10 PM during finals week.', 'category' => 'Student Services', 'priority' => 'medium'],
            ['title' => 'Scholarship Application Deadline', 'body' => 'Submit scholarship applications to the Office of Student Services before the published deadline.', 'category' => 'Student Services', 'priority' => 'high'],
        ];

        foreach ($announcements as $announcement) {
            Announcement::firstOrCreate(
                ['title' => $announcement['title']],
                $announcement + ['user_id' => $admin->id]
            );
        }
    }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Event;
use App\Models\User;
use Carbon\Carbon;

class EventSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::where('email', 'admin@university.edu')->first();
        if (!$user) return;

        $events = [
            [
                'user_id' => $user->id,
                'title' => 'NEMSU Tech Symposium',
                'description' => 'Annual technology symposium discussing software architecture.',
                'location' => 'Main University Auditorium',
                'date' => Carbon::now()->addDays(3)->toDateString(),
                'time_start' => '13:00:00',
                'time_end' => '17:00:00',
                'category' => 'Technology',
                'capacity' => 200,
                'status' => 'upcoming',
                'is_free' => true,
            ],
            [
                'user_id' => $user->id,
                'title' => 'Flutter Mobile App Workshop',
                'description' => 'A hands-on session on building modular mobile applications.',
                'location' => 'CS Computer Lab 1',
                'date' => Carbon::now()->addDays(7)->toDateString(),
                'time_start' => '09:00:00',
                'time_end' => '12:00:00',
                'category' => 'Academic',
                'capacity' => 35,
                'status' => 'upcoming',
                'is_free' => true,
            ]
        ];

        foreach ($events as $event) {
            Event::create($event);
        }
    }
}
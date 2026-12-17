<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class EventSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::where('email', config('app.admin_email'))->first();
        if (! $user) {
            return;
        }

        $events = [
            [
                'title' => 'NEMSU Tech Symposium',
                'description' => 'Annual technology symposium discussing software architecture.',
                'location' => 'Main University Auditorium',
                'days_from_now' => 3,
                'time_start' => '13:00:00',
                'time_end' => '17:00:00',
                'category' => 'Technology',
                'capacity' => 200,
                'status' => 'upcoming',
                'is_free' => true,
            ],
            [
                'title' => 'Flutter Mobile App Workshop',
                'description' => 'A hands-on session on building modular mobile applications.',
                'location' => 'CS Computer Lab 1',
                'days_from_now' => 7,
                'time_start' => '09:00:00',
                'time_end' => '12:00:00',
                'category' => 'Academic',
                'capacity' => 35,
                'status' => 'upcoming',
                'is_free' => true,
            ],
        ];

        foreach ($events as $event) {
            $start = Carbon::now()->addDays($event['days_from_now'])->setTimeFromTimeString($event['time_start']);
            $end = Carbon::parse($start->toDateString().' '.$event['time_end']);
            unset($event['days_from_now']);

            Event::updateOrCreate(
                ['user_id' => $user->id, 'title' => $event['title']],
                $event + [
                    'user_id' => $user->id,
                    'date' => $start->toDateString(),
                    'starts_at' => $start,
                    'ends_at' => $end,
                ]
            );
        }
    }
}

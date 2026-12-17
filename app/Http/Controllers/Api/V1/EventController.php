<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponseTrait;
use App\Models\Event;
use App\Models\EventRsvp;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EventController extends Controller
{
    use ApiResponseTrait;

    public function index(Request $request): JsonResponse
    {
        $events = $this->eventsQuery($request->user()->id)
            ->when($request->filled('category'), fn (Builder $query) => $query->where('category', $request->query('category')))
            ->when($request->filled('status'), fn (Builder $query) => $query->where('status', $request->query('status')))
            ->when($request->has('free'), fn (Builder $query) => $query->where('is_free', $request->boolean('free')))
            ->orderBy('date')
            ->orderBy('starts_at')
            ->get();

        $events->each(fn (Event $event) => $event->append(['rsvp_count', 'seats_available', 'is_full']));

        return $this->successResponse($events, 'Events retrieved successfully.');
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $event = $this->eventsQuery($request->user()->id)->find($id);

        if ($event === null) {
            return $this->notFoundResponse('Event');
        }

        return $this->successResponse(
            $event->append(['rsvp_count', 'seats_available', 'is_full']),
            'Event retrieved successfully.'
        );
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'location' => ['required', 'string', 'max:255'],
            'date' => ['required_without:starts_at', 'date', 'after_or_equal:today'],
            'time_start' => ['required_with:date', 'date_format:H:i:s'],
            'time_end' => ['required_with:date', 'date_format:H:i:s', 'after:time_start'],
            'category' => ['required_with:date', 'string', 'max:100'],
            'capacity' => ['required_with:date', 'integer', 'min:1'],
            'starts_at' => ['required_without:date', 'date'],
            'ends_at' => ['required_with:starts_at', 'date', 'after:starts_at'],
            'is_free' => ['nullable', 'boolean'],
            'contact_email' => ['nullable', 'email'],
            'registration_deadline' => ['nullable', 'date', 'before_or_equal:date'],
        ]);

        $event = Event::create($this->eventAttributes($validated) + [
            'user_id' => $request->user()->id,
            'status' => 'upcoming',
        ]);

        $event = $this->eventsQuery($request->user()->id)->findOrFail($event->id);

        return $this->successResponse(
            $event->append(['rsvp_count', 'seats_available', 'is_full']),
            'Event created successfully.',
            201
        );
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $event = Event::find($id);

        if ($event === null) {
            return $this->notFoundResponse('Event');
        }

        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['sometimes', 'string'],
            'location' => ['sometimes', 'string', 'max:255'],
            'date' => ['sometimes', 'date'],
            'time_start' => ['sometimes', 'date_format:H:i:s'],
            'time_end' => ['sometimes', 'date_format:H:i:s'],
            'category' => ['sometimes', 'string', 'max:100'],
            'capacity' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'status' => ['sometimes', 'in:upcoming,ongoing,past,cancelled'],
            'is_free' => ['sometimes', 'boolean'],
            'contact_email' => ['sometimes', 'nullable', 'email'],
            'registration_deadline' => ['sometimes', 'nullable', 'date'],
            'starts_at' => ['sometimes', 'date'],
            'ends_at' => ['sometimes', 'date'],
        ]);

        if (isset($validated['registration_deadline'])) {
            $effectiveDate = $validated['date'] ?? $event->date;

            if ($effectiveDate !== null && $validated['registration_deadline'] > $effectiveDate) {
                throw ValidationException::withMessages([
                    'registration_deadline' => 'The registration deadline must be on or before the event date.',
                ]);
            }
        }

        $event->update($this->eventAttributes($validated, $event));
        $event = $this->eventsQuery($request->user()->id)->findOrFail($event->id);

        return $this->successResponse(
            $event->append(['rsvp_count', 'seats_available', 'is_full']),
            'Event updated successfully.'
        );
    }

    public function destroy(string $id): JsonResponse
    {
        $event = Event::find($id);

        if ($event === null) {
            return $this->notFoundResponse('Event');
        }

        $event->delete();

        return $this->successResponse(null, 'Event deleted successfully.');
    }

    public function rsvp(Request $request, string $id): JsonResponse
    {
        return DB::transaction(function () use ($request, $id): JsonResponse {
            $event = Event::query()->lockForUpdate()->find($id);

            if ($event === null) {
                return $this->notFoundResponse('Event');
            }

            $user = $request->user();
            $existing = EventRsvp::where('user_id', $user->id)
                ->where('event_id', $event->id)
                ->exists();

            if ($existing) {
                return $this->errorResponse('You have already RSVPed to this event.', 409);
            }

            $event->loadCount([
                'rsvps as confirmed_rsvps_count' => fn (Builder $query) => $query->where('status', 'confirmed'),
            ]);

            if ($event->is_full) {
                return $this->errorResponse('This event is fully booked.', 409);
            }

            if ($event->registration_deadline !== null && now()->gt($event->registration_deadline->copy()->endOfDay())) {
                return $this->errorResponse('Registration deadline has passed.', 422);
            }

            $rsvp = EventRsvp::create([
                'user_id' => $user->id,
                'event_id' => $event->id,
                'status' => 'confirmed',
                'rsvp_at' => now(),
            ]);

            return $this->successResponse([
                'rsvp_id' => $rsvp->id,
                'event_id' => $event->id,
                'event_title' => $event->title,
                'event_date' => $event->date,
                'event_location' => $event->location,
                'user_name' => $user->name,
                'status' => 'confirmed',
                'rsvp_at' => $rsvp->rsvp_at->toDateTimeString(),
            ], "RSVP confirmed for \"{$event->title}\".", 201);
        });
    }

    private function eventsQuery(int $userId): Builder
    {
        return Event::with('organizer:id,name,role')
            ->withCount([
                'rsvps as confirmed_rsvps_count' => fn (Builder $query) => $query->where('status', 'confirmed'),
            ])
            ->withExists([
                'rsvps as is_rsvped' => fn (Builder $query) => $query
                    ->where('user_id', $userId)
                    ->where('status', 'confirmed'),
            ]);
    }

    private function eventAttributes(array $validated, ?Event $event = null): array
    {
        $attributes = Arr::except($validated, ['date', 'time_start', 'time_end', 'starts_at', 'ends_at']);
        $newScheduleFields = ['date', 'time_start', 'time_end'];

        if (array_intersect($newScheduleFields, array_keys($validated)) !== []) {
            $date = $validated['date'] ?? $event?->date;
            $timeStart = $validated['time_start'] ?? $event?->time_start;
            $timeEnd = $validated['time_end'] ?? $event?->time_end;

            if ($date === null || $timeStart === null || $timeEnd === null) {
                throw ValidationException::withMessages([
                    'date' => 'A date, start time, and end time are required to update the event schedule.',
                ]);
            }

            if ($timeEnd <= $timeStart) {
                throw ValidationException::withMessages([
                    'time_end' => 'The end time must be after the start time.',
                ]);
            }

            $attributes['date'] = $date;
            $attributes['time_start'] = $timeStart;
            $attributes['time_end'] = $timeEnd;
            $attributes['starts_at'] = Carbon::parse("{$date} {$timeStart}")->toDateTimeString();
            $attributes['ends_at'] = Carbon::parse("{$date} {$timeEnd}")->toDateTimeString();

            return $attributes;
        }

        if (array_intersect(['starts_at', 'ends_at'], array_keys($validated)) !== []) {
            $startsAt = Carbon::parse($validated['starts_at'] ?? $event?->starts_at);
            $endsAt = Carbon::parse($validated['ends_at'] ?? $event?->ends_at);

            if ($endsAt->lessThanOrEqualTo($startsAt)) {
                throw ValidationException::withMessages([
                    'ends_at' => 'The end time must be after the start time.',
                ]);
            }

            $attributes['starts_at'] = $startsAt->toDateTimeString();
            $attributes['ends_at'] = $endsAt->toDateTimeString();
            $attributes['date'] = $startsAt->toDateString();
            $attributes['time_start'] = $startsAt->format('H:i:s');
            $attributes['time_end'] = $endsAt->format('H:i:s');
        }

        return $attributes;
    }
}

<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'description',
        'location',
        'date',
        'time_start',
        'time_end',
        'category',
        'status',
        'is_free',
        'contact_email',
        'registration_deadline',
        'starts_at',
        'ends_at',
        'capacity',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'registration_deadline' => 'date',
            'is_free' => 'boolean',
        ];
    }

    public function organizer()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function attendees()
    {
        return $this->belongsToMany(User::class, 'event_rsvps')
            ->withPivot('status', 'rsvp_at')
            ->withTimestamps();
    }

    public function rsvps()
    {
        return $this->hasMany(EventRsvp::class);
    }

    public function getDateAttribute(mixed $value): ?string
    {
        if ($value !== null) {
            return Carbon::parse($value)->toDateString();
        }

        return $this->starts_at?->toDateString();
    }

    public function getTimeStartAttribute(mixed $value): ?string
    {
        if ($value !== null) {
            return substr((string) $value, 0, 8);
        }

        return $this->starts_at?->format('H:i:s');
    }

    public function getTimeEndAttribute(mixed $value): ?string
    {
        if ($value !== null) {
            return substr((string) $value, 0, 8);
        }

        return $this->ends_at?->format('H:i:s');
    }

    public function getRsvpCountAttribute(): int
    {
        return (int) ($this->attributes['confirmed_rsvps_count']
            ?? $this->rsvps()->where('status', 'confirmed')->count());
    }

    public function getSeatsAvailableAttribute(): ?int
    {
        return $this->capacity === null
            ? null
            : max(0, (int) $this->capacity - $this->rsvp_count);
    }

    public function getIsFullAttribute(): bool
    {
        return $this->capacity !== null && $this->rsvp_count >= $this->capacity;
    }
}

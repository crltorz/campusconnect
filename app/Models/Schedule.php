<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Schedule extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'subject_code', 'subject_name', 'day', 'time_start', 'time_end', 'room', 'semester', 'school_year', 'units'];

    public function user() { return $this->belongsTo(User::class); }

    public function scopeForDay(Builder $query, string $day): Builder
    {
        return $query->where('day', $day);
    }

    public function scopeCurrentSemester(Builder $query): Builder
    {
        return $query->where('semester', '1st')->where('school_year', '2025-2026');
    }
}

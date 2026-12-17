<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Grade extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'subject_code', 'subject_name', 'midterm_grade', 'final_grade', 'remarks', 'semester', 'school_year'];

    protected function casts(): array
    {
        return ['midterm_grade' => 'decimal:2', 'final_grade' => 'decimal:2'];
    }

    public function user() { return $this->belongsTo(User::class); }
}

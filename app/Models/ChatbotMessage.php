<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChatbotMessage extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'role', 'content', 'message', 'response', 'conversation_id', 'tokens_used'];

    public function user() { return $this->belongsTo(User::class); }
}

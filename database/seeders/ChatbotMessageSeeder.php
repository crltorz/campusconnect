<?php

namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\ChatbotMessage;
use App\Models\User;

class ChatbotMessageSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::where('email', 'admin@university.edu')->first();
        if (!$user) return;

        ChatbotMessage::create([
            'user_id' => $user->id,
            'message' => 'What libraries are available for UI mockups in Flutter?',
            'is_bot' => false,
        ]);
        ChatbotMessage::create([
            'user_id' => $user->id,
            'message' => 'For Flutter UI mockups, consider utilizing modular folder architectures with stateful widgets. You can also integrate Canva and Figma for initial visual planning.',
            'is_bot' => true,
        ]);
    }
}
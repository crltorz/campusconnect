<?php

namespace Database\Seeders;

use App\Models\ChatbotMessage;
use App\Models\User;
use Illuminate\Database\Seeder;

class ChatbotMessageSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::where('email', config('app.admin_email'))->first();
        if (! $user) {
            return;
        }

        $messages = [
            ['role' => 'user', 'content' => 'What libraries are available for UI mockups in Flutter?'],
            ['role' => 'assistant', 'content' => 'For Flutter UI mockups, consider utilizing modular folder architectures with stateful widgets. You can also integrate Canva and Figma for initial visual planning.'],
        ];

        foreach ($messages as $message) {
            ChatbotMessage::firstOrCreate(
                ['user_id' => $user->id, 'role' => $message['role'], 'content' => $message['content']]
            );
        }
    }
}

<?php

namespace Tests\Feature;

use App\Models\ChatbotMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatbotIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_chatbot_persists_user_and_assistant_messages(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/chatbot/messages', ['message' => 'Hello there']);

        $response->assertCreated();
        $response->assertJsonPath('data.user_message.content', 'Hello there');
        $response->assertJsonPath('data.assistant_message.role', 'assistant');
        $this->assertSame(2, ChatbotMessage::where('user_id', $user->id)->count());
        $this->assertDatabaseHas('chatbot_messages', [
            'user_id' => $user->id,
            'role' => 'user',
            'content' => 'Hello there',
        ]);
        $this->assertDatabaseHas('chatbot_messages', [
            'user_id' => $user->id,
            'role' => 'assistant',
        ]);
    }
}

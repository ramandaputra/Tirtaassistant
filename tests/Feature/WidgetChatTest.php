<?php

namespace Tests\Feature;

use App\Models\ChatSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WidgetChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_widget_session_can_be_started(): void
    {
        $response = $this->postJson('/api/widget/session');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'session_id',
                'greeting' => ['role', 'content', 'time'],
            ]);

        $this->assertDatabaseHas('chat_sessions', [
            'session_id' => $response->json('session_id'),
        ]);
    }

    public function test_widget_message_handles_instant_greeting(): void
    {
        $session = ChatSession::create([
            'session_id' => '11111111-2222-3333-4444-555555555555',
            'title' => 'Test Widget',
        ]);

        $response = $this->postJson('/api/widget/message', [
            'session_id' => $session->session_id,
            'message' => 'Halo',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('reply.role', 'assistant')
            ->assertSee('TirtAssistant');

        $this->assertDatabaseHas('chat_messages', [
            'chat_session_id' => $session->id,
            'role' => 'user',
            'content' => 'Halo',
        ]);
    }
}

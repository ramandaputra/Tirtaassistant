<?php

namespace Tests\Feature;

use App\Services\ChatAssistantService;
use Tests\TestCase;

class ChatAssistantServiceTest extends TestCase
{
    private ChatAssistantService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new ChatAssistantService;
    }

    public function test_it_provides_instant_reply_for_greetings(): void
    {
        $greetings = ['Halo', 'hai', 'SELAMAT PAGI', 'assalamualaikum', 'ping'];

        foreach ($greetings as $greet) {
            $reply = $this->service->findQuickReply($greet);
            $this->assertNotNull($reply, "Greeting '{$greet}' should have an instant reply");
            $this->assertStringContainsString('TirtAssistant', $reply['content']);
            $this->assertEmpty($reply['sources']);
        }
    }

    public function test_it_provides_instant_reply_for_gratitude(): void
    {
        $thanks = ['terima kasih', 'Makasih!', 'thanks', 'syukron'];

        foreach ($thanks as $word) {
            $reply = $this->service->findQuickReply($word);
            $this->assertNotNull($reply, "Gratitude '{$word}' should have an instant reply");
            $this->assertStringContainsString('Sama-sama', $reply['content']);
        }
    }

    public function test_it_provides_instant_reply_for_quick_action_buttons(): void
    {
        $actions = ['Cek Tagihan', 'Informasi Tarif', 'Cara Pembayaran', 'Gangguan Air', 'Pengaduan'];

        foreach ($actions as $action) {
            $reply = $this->service->findQuickReply($action);
            $this->assertNotNull($reply, "Action '{$action}' should have an instant reply");
            $this->assertNotEmpty($reply['content']);
        }
    }

    public function test_it_returns_null_for_unmatched_rag_queries(): void
    {
        $queries = [
            'Bagaimana cara pasang meteran air baru?',
            'Berapa denda keterlambatan pembayaran air?',
            'Dimana letak kantor cabang tirta kepri di batu 10?',
        ];

        foreach ($queries as $query) {
            $reply = $this->service->findQuickReply($query);
            $this->assertNull($reply, "RAG query '{$query}' should return null for AI/VectorSearch processing");
        }
    }

    public function test_it_formats_and_limits_history(): void
    {
        $messages = [
            ['id' => 1, 'role' => 'user', 'content' => 'msg 1'],
            ['id' => 2, 'role' => 'assistant', 'content' => 'msg 2'],
            ['id' => 3, 'role' => 'user', 'content' => 'msg 3'],
            ['id' => 4, 'role' => 'assistant', 'content' => 'msg 4'],
            ['id' => 5, 'role' => 'user', 'content' => 'msg 5'],
            ['id' => 6, 'role' => 'assistant', 'content' => 'msg 6'],
        ];

        $history = $this->service->formatHistory($messages, excludeMsgId: 6, limit: 4);

        $this->assertCount(4, $history);
        $this->assertEquals('msg 2', $history[0]['parts'][0]['text']);
        $this->assertEquals('model', $history[0]['role']);
        $this->assertEquals('user', $history[1]['role']);
    }
}

<?php

namespace App\Livewire;

use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Services\ChatAssistantService;
use App\Services\GeminiService;
use App\Services\VectorSearch;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Livewire\Component;
use Throwable;

class ChatInterface extends Component
{
    public $sessionId;

    public $messages = [];

    public $userMessage = '';

    public bool $isOpen = false;

    public bool $isMinimized = false;

    public bool $isExpanded = false;

    public $isTyping = false;

    public function mount()
    {
        $this->createNewSession();
    }

    public function createNewSession()
    {
        $this->sessionId = Str::uuid()->toString();

        $session = ChatSession::create([
            'session_id' => $this->sessionId,
            'title' => 'New Chat',
        ]);

        $this->messages = [];

        // Initial greeting
        $greeting = ChatMessage::create([
            'chat_session_id' => $session->id,
            'role' => 'assistant',
            'content' => 'Halo! Saya adalah TirtAssistant, AI Pembantu dari PERUMDA TIRTA KEPRI. Ada yang bisa saya bantu terkait?',
        ]);

        $greetingArray = $greeting->toArray();
        $greetingArray['time'] = $greeting->time;
        $this->messages[] = $greetingArray;
    }

    public function openChat(): void
    {
        $this->isOpen = true;
        $this->isMinimized = false;
    }

    public function closeChat(): void
    {
        $this->isOpen = false;
    }

    public function toggleMinimize(): void
    {
        $this->isMinimized = ! $this->isMinimized;
    }

    public function toggleExpand(): void
    {
        $this->isExpanded = ! $this->isExpanded;
        $this->isMinimized = false;
    }

    public function sendMessage(): void
    {
        $this->validate(['userMessage' => ['required', 'string', 'max:2000']]);

        // Keep chat widget open across Livewire requests
        $this->isOpen = true;

        // Gemini API can take time; ensure PHP doesn't kill the request early.
        set_time_limit(120);

        /** @var GeminiService $gemini */
        $gemini = app(GeminiService::class);

        /** @var VectorSearch $vectorSearch */
        $vectorSearch = app(VectorSearch::class);

        /** @var ChatAssistantService $assistant */
        $assistant = app(ChatAssistantService::class);

        $session = ChatSession::where('session_id', $this->sessionId)->first();
        if (! $session) {
            $this->createNewSession();
            $session = ChatSession::where('session_id', $this->sessionId)->first();
        }

        // 1. Save user message
        $userMsg = ChatMessage::create([
            'chat_session_id' => $session->id,
            'role' => 'user',
            'content' => $this->userMessage,
        ]);
        $userMsgArray = $userMsg->toArray();
        $userMsgArray['time'] = $userMsg->time;
        $this->messages[] = $userMsgArray;
        $messageText = $this->userMessage;
        $this->userMessage = '';
        $this->isTyping = true;

        $response = 'Maaf, terjadi kendala saat memproses pertanyaan Anda. Silakan coba lagi.';
        $sources = [];

        // Check for instant quick reply (greetings, pleasantries, quick buttons)
        $quickReply = $assistant->findQuickReply($messageText);
        if ($quickReply !== null) {
            $response = $quickReply['content'];
            $sources = $quickReply['sources'];
            $this->isTyping = false;
        } else {
            try {
                $searchResults = $vectorSearch->search($messageText);
                $sources = $vectorSearch->getSources($searchResults);

                if (empty($searchResults)) {
                    $response = 'Maaf, saya belum menemukan informasi mengenai hal tersebut di basis data kami. Silakan hubungi Customer Service Perumda Tirta Kepri atau coba gunakan kata kunci lain.';
                } else {
                    $context = $vectorSearch->buildContext($searchResults);
                    $history = $assistant->formatHistory($this->messages, $userMsg->id, 4);
                    $response = $gemini->chat($messageText, $context, $history)
                        ?? 'Maaf, terjadi kendala saat memproses pertanyaan Anda. Silakan coba lagi.';
                }
            } catch (Throwable $exception) {
                Log::error('Chat message could not be processed.', ['exception' => $exception->getMessage()]);
            } finally {
                $this->isTyping = false;
            }
        }

        $aiMsg = ChatMessage::create([
            'chat_session_id' => $session->id,
            'role' => 'assistant',
            'content' => $response,
            'sources' => $sources,
        ]);

        $aiMsgArray = $aiMsg->toArray();
        $aiMsgArray['time'] = $aiMsg->time;
        $this->messages[] = $aiMsgArray;
    }

    public function sendQuickMessage(string $message): void
    {
        $this->isOpen = true;
        $this->userMessage = $message;
        $this->sendMessage();
    }

    public function render()
    {
        return view('livewire.chat-interface');
    }
}

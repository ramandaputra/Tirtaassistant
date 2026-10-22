<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Service for Google Gemini API (Embeddings + Chat Completion)
 */
class GeminiService
{
    private string $apiKey;

    private string $embeddingModel;

    private string $chatModel;

    private string $baseUrl;

    public function __construct()
    {
        $this->apiKey = config('services.gemini.api_key', '');
        $this->embeddingModel = config('services.gemini.embedding_model', 'gemini-embedding-001');
        $this->chatModel = config('services.gemini.chat_model', 'gemini-3.5-flash');
        $this->baseUrl = 'https://generativelanguage.googleapis.com/v1beta';
    }

    /**
     * Generate embedding vector for a given text
     *
     * @return array<float>|null
     */
    public function generateEmbedding(string $text): ?array
    {
        try {
            $response = Http::timeout(15)->connectTimeout(4)->post(
                "{$this->baseUrl}/models/{$this->embeddingModel}:embedContent?key={$this->apiKey}",
                [
                    'model' => "models/{$this->embeddingModel}",
                    'content' => [
                        'parts' => [['text' => $text]],
                    ],
                    'taskType' => 'RETRIEVAL_DOCUMENT',
                ]
            );

            if ($response->failed()) {
                Log::error('Gemini embedding error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return null;
            }

            $data = $response->json();

            return $data['embedding']['values'] ?? null;
        } catch (\Exception $e) {
            Log::error('Gemini embedding exception', ['error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Generate embedding for a query (different task type for retrieval)
     *
     * @return array<float>|null
     */
    public function generateQueryEmbedding(string $query): ?array
    {
        try {
            $response = Http::timeout(8)->connectTimeout(3)->post(
                "{$this->baseUrl}/models/{$this->embeddingModel}:embedContent?key={$this->apiKey}",
                [
                    'model' => "models/{$this->embeddingModel}",
                    'content' => [
                        'parts' => [['text' => $query]],
                    ],
                    'taskType' => 'RETRIEVAL_QUERY',
                ]
            );

            if ($response->failed()) {
                Log::error('Gemini query embedding error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return null;
            }

            $data = $response->json();

            return $data['embedding']['values'] ?? null;
        } catch (\Exception $e) {
            Log::error('Gemini query embedding exception', ['error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Generate a chat completion using Gemini with RAG context
     *
     * @param  string  $context  Retrieved context from knowledge base
     * @param  array  $history  Previous messages [['role' => 'user'|'model', 'parts' => [['text' => '...']]]
     */
    public function chat(string $userMessage, string $context = '', array $history = []): ?string
    {
        $systemInstruction = 'Anda adalah TirtAssistant, asisten AI resmi dari PERUMDA AIR MINUM TIRTA KEPRI. '.
            'Jawablah pertanyaan pengguna secara ramah, akurat, jelas, terstruktur, dan LENGKAP berdasarkan konteks dokumen yang diberikan. '.
            'Sajikan rincian data, biaya/tarif, klasifikasi, serta langkah-langkah atau prosedur secara jelas menggunakan poin/bullet list agar mudah dipahami. '.
            'Hindari basa-basi pembuka yang bertele-tele, langsung berikan jawaban yang relevan dan tuntas. '.
            'Jika informasi tidak tercantum dalam konteks dokumen, sampaikan dengan sopan bahwa informasi tersebut belum tersedia di knowledge base resmi PERUMDA AIR MINUM TIRTA KEPRI dan arahkan pelanggan untuk menghubungi layanan pelanggan/kantor terdekat.';

        $userContent = $context
            ? "Konteks dari dokumen:\n\n{$context}\n\n---\n\nPertanyaan: {$userMessage}"
            : $userMessage;

        // Keep only the most recent conversation history to minimize token overhead and latency
        $recentHistory = array_slice($history, -4);

        $contents = array_merge($recentHistory, [
            [
                'role' => 'user',
                'parts' => [['text' => $userContent]],
            ],
        ]);

        $baseGenerationConfig = [
            'temperature' => 0.3,
            'topK' => 40,
            'topP' => 0.95,
            'maxOutputTokens' => 1500,
        ];

        // Fast candidate models in fallback order
        $candidateModels = array_unique(array_filter([
            $this->chatModel,
            'gemini-3.5-flash-lite',
            'gemini-3.1-flash-lite',
            'gemini-3.1-flash-lite-preview',
            'gemini-3.5-flash',
            'gemini-3-flash-preview',
        ]));

        foreach ($candidateModels as $model) {
            try {
                $generationConfig = $baseGenerationConfig;
                // Add thinkingBudget = 0 for models that support it (non-lite models) to avoid slow thinking
                if (! str_contains($model, 'lite')) {
                    $generationConfig['thinkingConfig'] = [
                        'thinkingBudget' => 0,
                    ];
                }

                $payload = [
                    'contents' => $contents,
                    'systemInstruction' => [
                        'parts' => [['text' => $systemInstruction]],
                    ],
                    'generationConfig' => $generationConfig,
                ];

                $response = Http::timeout(15)->connectTimeout(3)->post(
                    "{$this->baseUrl}/models/{$model}:generateContent?key={$this->apiKey}",
                    $payload
                );

                // If model does not support thinkingBudget (returns 400), retry once without thinkingConfig
                if ($response->status() === 400 && isset($payload['generationConfig']['thinkingConfig'])) {
                    $retryPayload = $payload;
                    unset($retryPayload['generationConfig']['thinkingConfig']);
                    $response = Http::timeout(15)->connectTimeout(3)->post(
                        "{$this->baseUrl}/models/{$model}:generateContent?key={$this->apiKey}",
                        $retryPayload
                    );
                }

                if ($response->successful()) {
                    $data = $response->json();
                    $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;
                    if ($text) {
                        return $text;
                    }
                }

                Log::warning("Gemini chat model [{$model}] failed (HTTP {$response->status()}), trying fallback model.", [
                    'status' => $response->status(),
                    'body' => substr($response->body(), 0, 200),
                ]);
            } catch (\Exception $e) {
                Log::warning("Gemini chat exception on [{$model}]: ".$e->getMessage());
            }
        }

        return 'Maaf, terjadi kesalahan saat menghubungi AI. Silakan coba lagi.';
    }
}

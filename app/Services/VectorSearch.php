<?php

namespace App\Services;

use App\Models\DocumentChunk;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Performs cosine similarity search against stored embeddings
 */
class VectorSearch
{
    public function __construct(private readonly GeminiService $gemini) {}

    /**
     * Clear cached active document chunks (call when documents are added/updated/deleted)
     */
    public static function clearChunksCache(): void
    {
        Cache::forget('active_doc_chunks');
        Cache::forget('active_doc_chunks_data');
    }

    /**
     * Safely load active chunks with document info
     *
     * @return array<array{id: int, chunk_index: int, content: string, embedding: array, document_name: string}>
     */
    public function getActiveChunks(): array
    {
        try {
            $cached = Cache::remember('active_doc_chunks_data', 1800, function () {
                return DocumentChunk::with('document:id,original_name')
                    ->whereNotNull('embedding')
                    ->whereHas('document', fn ($q) => $q->where('status', 'ready'))
                    ->get()
                    ->map(fn ($chunk) => [
                        'id' => $chunk->id,
                        'chunk_index' => $chunk->chunk_index,
                        'content' => $chunk->content,
                        'embedding' => $chunk->embedding,
                        'document_name' => $chunk->document->original_name ?? 'Dokumen',
                    ])
                    ->all();
            });

            if (is_array($cached)) {
                return $cached;
            }
        } catch (\Throwable) {
            // If cache serialization fails, fall back cleanly to direct DB query
        }

        return DocumentChunk::with('document:id,original_name')
            ->whereNotNull('embedding')
            ->whereHas('document', fn ($q) => $q->where('status', 'ready'))
            ->get()
            ->map(fn ($chunk) => [
                'id' => $chunk->id,
                'chunk_index' => $chunk->chunk_index,
                'content' => $chunk->content,
                'embedding' => $chunk->embedding,
                'document_name' => $chunk->document->original_name ?? 'Dokumen',
            ])
            ->all();
    }

    /**
     * Search for the most relevant chunks given a query
     *
     * @param  int  $topK  Number of results to return (default 4 for rich, complete answers)
     * @param  float  $minScore  Minimum similarity score (0-1)
     * @return array<array{chunk: array|DocumentChunk, score: float}>
     */
    public function search(string $query, int $topK = 4, float $minScore = 0.25): array
    {
        $normalizedQuery = trim(mb_strtolower($query));
        if ($normalizedQuery === '') {
            return [];
        }

        // Cache query embeddings to eliminate API roundtrip for identical/similar questions (TTL 7 days)
        $cacheKey = 'q_emb_'.md5($normalizedQuery);
        $queryEmbedding = Cache::remember($cacheKey, 604800, function () use ($query) {
            return $this->gemini->generateQueryEmbedding($query);
        });

        if (! $queryEmbedding) {
            return [];
        }

        $chunks = $this->getActiveChunks();

        if (empty($chunks)) {
            return [];
        }

        // Precompute normA once outside loop for maximum cosine similarity calculation speed
        $normA = 0.0;
        foreach ($queryEmbedding as $valA) {
            $normA += $valA * $valA;
        }
        $sqrtNormA = sqrt($normA);

        if ($sqrtNormA == 0.0) {
            return [];
        }

        // Compute cosine similarity for each chunk
        $results = [];
        foreach ($chunks as $chunk) {
            $chunkEmbedding = is_array($chunk) ? ($chunk['embedding'] ?? null) : $chunk->embedding;
            if (empty($chunkEmbedding) || count($queryEmbedding) !== count($chunkEmbedding)) {
                continue;
            }

            $dotProduct = 0.0;
            $normB = 0.0;
            foreach ($queryEmbedding as $i => $valA) {
                $valB = $chunkEmbedding[$i];
                $dotProduct += $valA * $valB;
                $normB += $valB * $valB;
            }

            $denominator = $sqrtNormA * sqrt($normB);
            if ($denominator > 0.0) {
                $score = $dotProduct / $denominator;
                if ($score >= $minScore) {
                    $results[] = [
                        'chunk' => $chunk,
                        'score' => $score,
                    ];
                }
            }
        }

        // Sort by similarity descending
        usort($results, fn ($a, $b) => $b['score'] <=> $a['score']);

        // Return top K results
        return array_slice($results, 0, $topK);
    }

    /**
     * Build context string from search results
     *
     * @param  array  $results  Output from search()
     */
    public function buildContext(array $results): string
    {
        if (empty($results)) {
            return '';
        }

        $contextParts = [];
        foreach ($results as $index => $result) {
            $chunk = $result['chunk'];
            $docName = is_array($chunk)
                ? ($chunk['document_name'] ?? 'Dokumen')
                : ($chunk->document->original_name ?? 'Dokumen');
            $content = is_array($chunk) ? ($chunk['content'] ?? '') : ($chunk->content ?? '');
            $score = round($result['score'] * 100, 1);

            $contextParts[] = "[Sumber {$index}: {$docName} (relevansi: {$score}%)]\n{$content}";
        }

        return implode("\n\n---\n\n", $contextParts);
    }

    /**
     * Get source info for display in chat
     */
    public function getSources(array $results): array
    {
        return array_map(function ($r) {
            $chunk = $r['chunk'];
            $docName = is_array($chunk)
                ? ($chunk['document_name'] ?? 'Dokumen')
                : ($chunk->document->original_name ?? 'Unknown');
            $chunkIndex = is_array($chunk) ? ($chunk['chunk_index'] ?? 0) : ($chunk->chunk_index ?? 0);
            $content = is_array($chunk) ? ($chunk['content'] ?? '') : ($chunk->content ?? '');

            return [
                'document' => $docName,
                'chunk_index' => $chunkIndex,
                'score' => round($r['score'] * 100, 1),
                'preview' => Str::limit($content, 150),
            ];
        }, $results);
    }

    /**
     * Compute cosine similarity between two vectors
     *
     * @param  array<float>  $vecA
     * @param  array<float>  $vecB
     * @return float Value between -1 and 1 (1 = identical direction)
     */
    private function cosineSimilarity(array $vecA, array $vecB): float
    {
        if (count($vecA) !== count($vecB)) {
            return 0.0;
        }

        $dotProduct = 0.0;
        $normA = 0.0;
        $normB = 0.0;

        foreach ($vecA as $i => $valA) {
            $valB = $vecB[$i];
            $dotProduct += $valA * $valB;
            $normA += $valA * $valA;
            $normB += $valB * $valB;
        }

        $denominator = sqrt($normA) * sqrt($normB);

        if ($denominator == 0.0) {
            return 0.0;
        }

        return $dotProduct / $denominator;
    }
}

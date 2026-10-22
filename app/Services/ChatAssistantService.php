<?php

namespace App\Services;

use App\Models\ChatMessage;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class ChatAssistantService
{
    /**
     * Check if a user message has a deterministic instant response (greetings, pleasantries, quick actions).
     * Returns an array with 'content' and 'sources' or null if it should be handled via RAG/AI.
     *
     * @return array{content: string, sources: array}|null
     */
    public function findQuickReply(string $message): ?array
    {
        $clean = Str::lower(trim($message));
        $clean = preg_replace('/[^\p{L}\p{N}\s]/u', '', $clean) ?? $clean;
        $clean = trim(preg_replace('/\s+/', ' ', $clean) ?? $clean);

        if ($clean === '') {
            return null;
        }

        // 1. Greetings & Salam
        $greetings = [
            'halo', 'hai', 'hi', 'hello', 'hey', 'hei', 'assalamualaikum', 'assalamu alaikum',
            'selamat pagi', 'selamat siang', 'selamat sore', 'selamat malam',
            'pagi', 'siang', 'sore', 'malam', 'ping', 'p',
        ];

        if (in_array($clean, $greetings, true)) {
            return [
                'content' => "Halo! 👋 Saya **TirtAssistant**, asisten virtual resmi dari **Perumda Air Minum Tirta Kepri**.\n\nAda yang bisa saya bantu hari ini? Anda dapat bertanya seputar:\n• Pendaftaran & biaya sambungan baru\n• Info tarif & pengecekan tagihan air\n• Cara pembayaran tagihan\n• Laporan gangguan atau keluhan pipa",
                'sources' => [],
            ];
        }

        // 2. Gratitude (Terima kasih)
        $gratitude = [
            'terima kasih', 'terimakasih', 'makasih', 'makasi', 'thanks', 'thank you', 'tengkyu', 'syukron',
        ];

        if (in_array($clean, $gratitude, true)) {
            return [
                'content' => 'Sama-sama! Senang bisa membantu Anda. 😊 Jika ada pertanyaan lain seputar layanan Perumda Tirta Kepri, silakan tanyakan kapan saja.',
                'sources' => [],
            ];
        }

        // 3. Farewell (Perpisahan)
        $farewell = [
            'selamat tinggal', 'sampai jumpa', 'bye', 'dadah',
        ];

        if (in_array($clean, $farewell, true)) {
            return [
                'content' => 'Sampai jumpa! Terima kasih telah menghubungi Perumda Air Minum Tirta Kepri. Semoga hari Anda menyenangkan! 💧',
                'sources' => [],
            ];
        }

        // 4. Identity
        $identity = [
            'siapa kamu', 'siapa anda', 'kamu siapa', 'anda siapa', 'bot apa ini', 'apakah kamu ai',
        ];

        if (in_array($clean, $identity, true)) {
            return [
                'content' => 'Saya **TirtAssistant**, asisten virtual berbasis kecerdasan buatan (AI) dari **Perumda Air Minum Tirta Kepri**. Saya siap membantu Anda menjawab berbagai pertanyaan seputar layanan pelanggan, tarif air, pasang baru, serta informasi pengaduan.',
                'sources' => [],
            ];
        }

        // 5. Standard Quick Action Buttons
        if ($clean === 'cek tagihan') {
            return [
                'content' => "Untuk mengecek tagihan rekening air Perumda Tirta Kepri, Anda dapat:\n1. Menggunakan menu pengecekan tagihan di website/aplikasi resmi Tirta Kepri dengan memasukkan **Nomor Sambungan / ID Pelanggan**.\n2. Melalui aplikasi Mobile Banking (Bank Riau Kepri Syariah, BRI, BNI, Mandiri, BCA) atau e-Wallet (Tokopedia, Shopee, DANA) pada menu pembayaran PDAM / Tirta Kepri.\n3. Datang langsung ke loket kantor pelayanan Perumda Tirta Kepri terdekat.",
                'sources' => [],
            ];
        }

        if ($clean === 'informasi tarif' || $clean === 'info tarif') {
            return [
                'content' => "Tarif air minum Perumda Tirta Kepri dihitung secara berjenjang (progresif) berdasarkan **Kelompok Pelanggan** (Sosial, Rumah Tangga, Niaga, dan Industri) serta volume pemakaian (m³).\n\nUntuk melihat rincian tarif spesifik per golongan pelanggan, silakan tanyakan golongan pelanggan yang ingin Anda ketahui (contoh: *tarif rumah tangga*).",
                'sources' => [],
            ];
        }

        if ($clean === 'cara pembayaran' || $clean === 'pembayaran') {
            return [
                'content' => "Pembayaran tagihan air Perumda Tirta Kepri dapat dilakukan melalui berbagai kanal:\n• **Mobile & Internet Banking**: Bank Riau Kepri Syariah, BRI, BNI, Mandiri, BCA.\n• **E-Wallet & E-Commerce**: Tokopedia, Shopee, DANA, OVO, LinkAja.\n• **Gerai Retail**: Indomaret, Alfamart, dan Kantor Pos.\n• **Loket Resmi**: Kantor Kas / Pelayanan Perumda Air Minum Tirta Kepri.",
                'sources' => [],
            ];
        }

        if ($clean === 'gangguan air' || $clean === 'gangguan') {
            return [
                'content' => "Jika Anda mengalami gangguan aliran air (air mati, aliran kecil, atau keruh), mohon persiapkan:\n1. **Nomor Pelanggan (ID Pelanggan)**\n2. **Alamat lengkap lokasi gangguan**\n3. **Uraian keluhan**\n\nLaporkan melalui kontak pengaduan resmi atau loket kantor terdekat agar tim teknis Perumda Tirta Kepri dapat segera melakukan pengecekan ke lapangan.",
                'sources' => [],
            ];
        }

        if ($clean === 'pengaduan') {
            return [
                'content' => "Layanan Pengaduan Pelanggan Perumda Air Minum Tirta Kepri:\n• **Loket Pengaduan**: Kunjungi kantor pelayanan Tirta Kepri terdekat di wilayah Anda.\n• **Call Center / WhatsApp Pengaduan**: Sampaikan keluhan disertai Nomor Pelanggan dan alamat lengkap.\n• **Laporan Kebocoran Pipa**: Laporkan titik kebocoran di fasilitas umum agar penanganan dapat diprioritaskan.",
                'sources' => [],
            ];
        }

        return null;
    }

    /**
     * Format conversation history for Gemini, limiting to the most recent messages for speed.
     *
     * @param  iterable<ChatMessage|array>  $messages
     * @return array<array{role: string, parts: array<array{text: string}>}>
     */
    public function formatHistory(iterable $messages, ?int $excludeMsgId = null, int $limit = 4): array
    {
        $collection = $messages instanceof Collection ? $messages : collect($messages);

        return $collection
            ->filter(fn ($msg) => ($msg['id'] ?? null) !== $excludeMsgId)
            ->slice(-$limit)
            ->map(fn ($msg) => [
                'role' => ($msg['role'] ?? 'user') === 'user' ? 'user' : 'model',
                'parts' => [['text' => (string) ($msg['content'] ?? '')]],
            ])
            ->values()
            ->toArray();
    }
}

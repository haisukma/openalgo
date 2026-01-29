<?php

namespace App\Repositories;

use App\Repositories\Interfaces\AIChatRepositoryInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AIChatRepository implements AIChatRepositoryInterface
{
    private string $fastApiUrl;
    private bool $enableAutoRewrite = false;

    public function __construct()
    {
        $this->fastApiUrl = rtrim(env('FASTAPI_URL', 'http://127.0.0.1:8007'), '/');
    }

    public function sendToFastAPI(
        ?string $question,
        string $language,
        ?string $symbols,
        string $session_id,
        array $files = []
    ): array {
        // ✅ PERBAIKAN KRITIS: Tentukan endpoint berdasarkan ada/tidak files
        if (empty($files)) {
            $endpoint = $this->fastApiUrl . '/chat';
            Log::info('📝 [ROUTING] Text-only request → /chat');
        } else {
            $endpoint = $this->fastApiUrl . '/universal_analysis';
            Log::info('📁 [ROUTING] File request → /universal_analysis', [
                'file_count' => count($files),
                'file_names' => array_map(fn($f) => $f->getClientOriginalName(), $files)
            ]);
        }

        Log::info('🚀 [REPOSITORY] Starting FastAPI request', [
            'endpoint' => $endpoint,
            'question_length' => strlen($question ?? ''),
            'language' => $language,
            'symbols' => $symbols,
            'session_id' => $session_id,
            'file_count' => count($files)
        ]);

        // ✅ GUNAKAN FORM DATA JIKA TIDAK ADA FILES (BUKAN JSON)
        if (empty($files)) {
            return $this->sendFormRequest($endpoint, $question, $language, $symbols, $session_id);
        }

        // ✅ GUNAKAN MULTIPART JIKA ADA FILES
        return $this->sendMultipartRequest($endpoint, $question, $language, $symbols, $session_id, $files);
    }

    /**
     * ✅ FIXED: Kirim FORM DATA (untuk tanpa files) dengan field "question"
     */
    private function sendFormRequest(
        string $endpoint,
        ?string $question,
        string $language,
        ?string $symbols,
        string $session_id
    ): array {
        try {
            // ✅ FIXED: Gunakan field "question" bukan "message"
            $data = [
                'question' => $question ?? '', // ✅ FIELD YANG BENAR
                'language' => $language,
                'session_id' => $session_id
            ];

            // Tambahkan symbols jika ada
            if (!empty($symbols)) {
                $data['symbols'] = $symbols;
            }

            Log::debug('📤 [REPOSITORY] Sending FORM DATA to FastAPI', [
                'endpoint' => $endpoint,
                'data_fields' => array_keys($data),
                'question_length' => strlen($data['question'])
            ]);

            $response = Http::timeout(30)
                ->asForm() // ✅ PERUBAHAN PENTING: asForm() bukan asJson()
                ->post($endpoint, $data);

            Log::debug('📨 [REPOSITORY] FORM DATA Response received', [
                'status' => $response->status(),
                'successful' => $response->successful()
            ]);

            if ($response->successful()) {
                $responseData = $response->json();
                return $this->cleanAiResponse($responseData);
            } else {
                $errorBody = $response->body();
                Log::error('❌ [REPOSITORY] FastAPI FORM DATA error', [
                    'status' => $response->status(),
                    'endpoint' => $endpoint,
                    'body' => $errorBody
                ]);

                return [
                    'error' => 'FastAPI error: ' . $response->status(),
                    'status' => $response->status(),
                    'body' => $errorBody
                ];
            }

        } catch (\Exception $e) {
            Log::error('💥 [REPOSITORY] FORM DATA request exception', [
                'endpoint' => $endpoint,
                'error' => $e->getMessage()
            ]);
            return [
                'error' => 'FORM DATA request failed: ' . $e->getMessage(),
                'status' => 500
            ];
        }
    }

    /**
     * ✅ FIXED: Kirim multipart request dengan field "question"
     */
    private function sendMultipartRequest(
        string $endpoint,
        ?string $question,
        string $language,
        ?string $symbols,
        string $session_id,
        array $files
    ): array {
        try {
            // ✅ FIXED: Gunakan field "question" bukan "message"
            $multipart = [
                ['name' => 'question', 'contents' => $question ?? ''], // ✅ FIELD YANG BENAR
                ['name' => 'language', 'contents' => $language],
                ['name' => 'session_id', 'contents' => $session_id],
            ];

            if (!empty($symbols)) {
                $multipart[] = ['name' => 'symbols', 'contents' => $symbols];
            }

            // Tambahkan files
            foreach ($files as $file) {
                if ($file instanceof UploadedFile && $file->isValid()) {
                    $multipart[] = [
                        'name' => 'files',
                        'contents' => fopen($file->getRealPath(), 'r'),
                        'filename' => $file->getClientOriginalName(),
                        'headers' => ['Content-Type' => $file->getMimeType()]
                    ];
                }
            }

            Log::debug('📤 [REPOSITORY] Sending multipart to FastAPI', [
                'endpoint' => $endpoint,
                'parts_count' => count($multipart),
                'parts_names' => array_map(fn($part) => $part['name'], $multipart),
                'file_count' => count(array_filter($multipart, fn($part) => $part['name'] === 'files'))
            ]);

            $response = Http::timeout(120)
                ->asMultipart()
                ->post($endpoint, $multipart);

            Log::debug('📨 [REPOSITORY] Multipart Response received', [
                'status' => $response->status(),
                'successful' => $response->successful(),
                'endpoint' => $endpoint
            ]);

            if ($response->successful()) {
                $responseData = $response->json();
                return $this->cleanAiResponse($responseData);
            } else {
                $errorBody = $response->body();
                Log::error('❌ [REPOSITORY] FastAPI multipart error', [
                    'status' => $response->status(),
                    'endpoint' => $endpoint,
                    'body' => $errorBody
                ]);

                return [
                    'error' => 'FastAPI error: ' . $response->status(),
                    'status' => $response->status(),
                    'body' => $errorBody
                ];
            }

        } catch (\Exception $e) {
            Log::error('💥 [REPOSITORY] Multipart request exception', [
                'endpoint' => $endpoint,
                'error' => $e->getMessage()
            ]);
            return [
                'error' => 'Multipart request failed: ' . $e->getMessage(),
                'status' => 500
            ];
        }
    }

    /**
     * ULTRA-COMPLETE cleaner: robust, tolerant, preserves readable text while removing model tags / noise
     */
    private function cleanUltra(string $text): string
    {
        if ($text === null || $text === '') return $text;
        $original = $text;

        // 1) Trim left and right first to remove leading/trailing whitespace
        $text = trim($text);

        // 2) Replace Windows escaped newlines and tabs
        $text = preg_replace('/\\r\\n|\\n|\\t/', "\n", $text);

        // 3) Remove explicit model tokens and brackets (tolerant to spaces)
        $patterns = [
            '/\s*<\s*\/\s*s\s*>/i', // </s>
            '/\s*<\s*s\s*>/i',        // <s>
            '/\s*\[\s*(?:INST|\/INST|OUT|\/OUT|B_INST|\/B_INST|SYS|\/SYS)\s*\]\s*/i',
            '/\s*<<.*?>>/s',           // <<...>>
            '/\s*\[\/?assistant\s*\]/i',
            '/<\/?(assistant|prompter|analysis|reasoning)[^>]*>/si'
        ];
        foreach ($patterns as $p) {
            $text = preg_replace($p, ' ', $text);
        }

        // 4) Remove labeled sections like ### Instruction / ### Response
        $text = preg_replace('/^\s*#{1,6}\s*(Instruction|Response|System)\s*:?/mi', ' ', $text);
        $text = preg_replace('/^\s*###\s*Metadata[\s\S]*?---/mi', ' ', $text);

        // 5) Remove accidental JSON/YAML blocks (very permissive)
        $text = preg_replace('/\{\s*"answer"[\s\S]*?\}/i', ' ', $text);
        $text = preg_replace('/^\s*---[\s\S]*?---/m', ' ', $text);

        // 6) Strip HTML tags but keep content (avoid destroying plain text)
        $text = strip_tags($text);

        // 7) Normalize common unicode junk to spaces
        $unicodeJunk = ["…", "–", "—", "•", "·", "►", "▪", "●", "✓", "✔", "✖", "❌", "✅", "“", "”", "‘", "’", "＂", "″"];
        $text = str_replace($unicodeJunk, ' ', $text);

        // 8) Replace escaped slashes and leftover backslashes
        $text = str_replace(['\\n', '\\t', '\\r'], ' ', $text);
        $text = preg_replace('/\\+/', '', $text);

        // 9) Remove code fences but keep inner text where reasonable
        $text = preg_replace('/```[\s\S]*?```/m', ' ', $text); // remove full code fences
        $text = preg_replace('/`{1,2}([^`]+)`{1,2}/', '$1', $text); // inline code

        // 10) Convert markdown links [text](url) => text
        $text = preg_replace('/\[(.*?)\]\((?:.*?)\)/', '$1', $text);

        // 11) Remove markdown headers, lists and list numbers (but keep content)
        $text = preg_replace('/^\s*#{1,6}\s*/m', '', $text);
        $text = preg_replace('/^\s*[-*+]\s+/m', '', $text);
        $text = preg_replace('/^\s*\d+\.\s+/m', '', $text);

        // 12) Remove leftover bracket-like tokens: [XYZ], (###) etc.
        $text = preg_replace('/\[+[^\]]*\]+/', ' ', $text);
        $text = preg_replace('/\(+[^\)]*\)+/', ' ', $text);

        // 13) Normalize whitespace and newlines
        $text = preg_replace('/\r\n|\r/', "\n", $text);
        $text = preg_replace('/\n{3,}/', "\n\n", $text);
        $text = preg_replace('/[ \t]{2,}/', ' ', $text);
        $text = preg_replace('/[ ]+\n/', "\n", $text);

        // 14) Trim every line and remove empty lines
        $lines = array_map('trim', explode("\n", $text));
        $lines = array_filter($lines, fn($l) => $l !== '' && !ctype_space($l));
        $text = implode("\n", $lines);

        // 15) Aggressive final cleanup: remove leftover bracket tags like [OUT], <s>, etc.
        $text = preg_replace('/\s*<[^>]+>\s*/', ' ', $text);
        $text = preg_replace('/\s*\[[^\]]+\]\s*/', ' ', $text);

        // 16) Final whitespace normalization
        $text = preg_replace('/\s{2,}/', ' ', $text);
        $text = trim($text);

        // 17) Optional auto rewrite (tidy grammar/format) — disabled by default
        if ($this->enableAutoRewrite && strlen($text) > 0) {
            $text = $this->autoRewrite($text);
        }

        // Log
        if ($original !== $text) {
            Log::info('🧽 [ULTRA-CLEANER] Cleaned AI output', [
                'before_preview' => substr($original, 0, 200),
                'after_preview' => substr($text, 0, 200),
                'removed_chars' => strlen($original) - strlen($text)
            ]);
        }

        return $text;
    }

    /**
     * Lightweight auto-rewrite: punctuation spacing, sentence capitalization, and paragraph tidy.
     * NOTE: This is intentionally conservative to avoid changing technical content.
     */
    private function autoRewrite(string $text): string
    {
        // normalize spaces around punctuation
        $text = preg_replace('/\s*([,:;\.\?\!])\s*/', '$1 ', $text);
        // ensure single space after sentence-ending punctuation
        $text = preg_replace('/([\.\?\!])\s*/', '$1 ', $text);

        // collapse multiple spaces
        $text = preg_replace('/\s{2,}/', ' ', $text);

        // capitalize first letter after a newline or start
        $text = preg_replace_callback('/(^|\.|\!|\?)\s*(\w)/', function ($m) {
            return $m[1] . strtoupper($m[2]);
        }, $text);

        // trim
        return trim($text);
    }

    /**
     * Manual cleaning sebagai fallback
     */
    private function cleanAiOutputManual(string $text): string
    {
        if ($text === null) return $text;

        $replacements = [
            '[OUT]' => '',
            '[/OUT]' => '',
            '[\\/OUT]' => '',
            '[B_INST]' => '',
            '[/B_INST]' => '',
            '[INST]' => '',
            '[/INST]' => '',
            '<s>' => '',
            '</s>' => '',
            '**' => '',
            '__' => '',
            '~~' => '',
            '`' => '',
        ];

        $text = str_replace(array_keys($replacements), array_values($replacements), $text);
        return trim($text);
    }

    /**
     * Debug function untuk melihat raw response
     */
    private function debugRawResponse(array $responseData): void
    {
        Log::debug('🐛 [DEBUG] RAW RESPONSE FROM FASTAPI', [
            'answer_type' => gettype($responseData['answer'] ?? 'null'),
            'answer_length' => strlen($responseData['answer'] ?? ''),
            'answer_preview' => substr($responseData['answer'] ?? '', 0, 200),
            'mode' => $responseData['mode'] ?? 'unknown',
            'has_symbols' => !empty($responseData['symbols'] ?? [])
        ]);
    }

    /**
     * Bersihkan seluruh response data dari formatting AI
     */
    private function cleanAiResponse(array $responseData): array
    {
        $this->debugRawResponse($responseData);

        $fieldsToClean = ['answer', 'analysis', 'summary', 'content', 'response', 'text'];

        foreach ($fieldsToClean as $field) {
            if (isset($responseData[$field]) && is_string($responseData[$field])) {
                $original = $responseData[$field];

                // 1) Basic manual pass to catch simple bracket tags
                $cleaned = $this->cleanAiOutputManual($original);

                // 2) Ultra cleaning (regex heavy)
                $cleaned = $this->cleanUltra($cleaned);

                // 3) Aggressive fallback if something remains
                if (preg_match('/\[[A-Z_]+\]/i', $cleaned) || preg_match('/<\/?s>/i', $cleaned)) {
                    Log::warning('⚠️ [CLEANER] Aggressive cleaning fallback triggered', [
                        'field' => $field,
                        'sample' => substr($cleaned, 0, 200)
                    ]);
                    $cleaned = preg_replace('/\[\/?[A-Z0-9_]+\]/i', ' ', $cleaned);
                    $cleaned = preg_replace('/<[^>]+>/', ' ', $cleaned);
                }

                // 4) Final trim + line normalization
                $cleaned = preg_replace('/\s*\n\s*/', "\n", $cleaned);
                $cleaned = preg_replace('/\n{3,}/', "\n\n", $cleaned);
                $cleaned = trim($cleaned);

                // 5) Optional auto rewrite
                if ($this->enableAutoRewrite && strlen($cleaned) > 0) {
                    $cleaned = $this->autoRewrite($cleaned);
                }

                $responseData[$field] = $cleaned;

                // Log hasil akhir singkat
                Log::info('✅ [CLEANER] Final cleaning result', [
                    'field' => $field,
                    'original_length' => strlen($original),
                    'final_length' => strlen($responseData[$field]),
                    'final_preview' => substr($responseData[$field], 0, 150)
                ]);
            }
        }

        return $responseData;
    }
}
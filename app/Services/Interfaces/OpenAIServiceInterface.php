<?php

declare(strict_types=1);

namespace App\Services\Interfaces;

interface OpenAIServiceInterface
{
    /**
     * Panggil OpenAI Responses API (/v1/responses).
     *
     * @param  string      $prompt     Teks prompt lengkap yang akan dikirim ke model
     * @param  string|null $model      Model yang dipakai (default ambil dari config/services.php)
     * @param  int         $maxTokens  Batas token output (default 1200)
     *
     * @return array{
     *   ok: bool,
     *   text?: string,
     *   error?: string,
     *   raw?: mixed
     * }
     *
     * Contoh hasil sukses:
     * [
     *   'ok'   => true,
     *   'text' => '...hasil analisis...',
     *   'raw'  => [...response JSON utuh...],
     * ]
     *
     * Contoh hasil error:
     * [
     *   'ok'    => false,
     *   'error' => 'pesan error',
     *   'raw'   => [...response JSON kalau ada...],
     * ]
     */
    public function responses(string $prompt, ?string $model = null, int $maxTokens = 1200): array;
}

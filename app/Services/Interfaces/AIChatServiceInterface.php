<?php

namespace App\Services\Interfaces;

use Illuminate\Http\UploadedFile;

interface AIChatServiceInterface
{
    public function sendMessage(
        ?string $question,
        string $language,
        ?string $symbols,
        string $session_id,
        array $files = []
    ): array;
}

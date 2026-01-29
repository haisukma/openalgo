<?php

namespace App\Repositories\Interfaces;

use Illuminate\Http\UploadedFile;

interface AIChatRepositoryInterface
{
    public function sendToFastAPI(
        ?string $question,
        string $language,
        ?string $symbols,
        string $session_id,
        array $files = []
    ): array;
}

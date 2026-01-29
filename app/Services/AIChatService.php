<?php

namespace App\Services;

use App\Services\Interfaces\AIChatServiceInterface;
use App\Repositories\Interfaces\AIChatRepositoryInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;

class AIChatService implements AIChatServiceInterface
{
    private AIChatRepositoryInterface $aiChatRepository;

    public function __construct(AIChatRepositoryInterface $aiChatRepository)
    {
        $this->aiChatRepository = $aiChatRepository;
    }

    public function sendMessage(
        ?string $question,
        string $language,
        ?string $symbols,
        string $session_id,
        array $files = []
    ): array {
        try {
            Log::info('AI Chat Service: Processing message', [
                'has_question' => !empty($question),
                'language' => $language,
                'symbols' => $symbols,
                'session_id' => $session_id,
                'file_count' => count($files)
            ]);

            return $this->aiChatRepository->sendToFastAPI(
                question: $question,
                language: $language,
                symbols: $symbols,
                session_id: $session_id,
                files: $files
            );
        } catch (\Exception $e) {
            Log::error('AI Chat Service Error: ' . $e->getMessage(), [
                'exception' => $e,
                'question' => $question,
                'language' => $language
            ]);
            
            throw new \Exception('Failed to communicate with AI service: ' . $e->getMessage());
        }
    }
}

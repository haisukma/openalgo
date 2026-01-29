<?php

declare(strict_types=1);

namespace App\Services\Interfaces;

interface CompanyAiAnalysisServiceInterface
{
    public function buildSnapshot(string $symbol): array;
    public function formatSnapshotForPrompt(array $snapshot): string;
    public function buildAnalysisPrompt(string $ticker, string $avContext = ''): string;
    public function buildOutputSkeleton(string $ticker): string;
    public function callOpenAIResponses(string $prompt, string $model, int $maxTokens = 1200): array;
}

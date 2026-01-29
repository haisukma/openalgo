<?php

namespace App\Jobs;

use App\Repositories\Interfaces\CompanyOverviewRepositoryInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SyncCompanyOverviewJob implements ShouldQueue
{
    use InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;
    public int $backoff = 60; // detik

    public function __construct(public string $symbol) {}

    public function handle(CompanyOverviewRepositoryInterface $repo): void
    {
        $symbol  = $this->symbol;
        $payload = $repo->fetchOverview($symbol);

        // Rate limited / note → simpan placeholder
        if (isset($payload['_rate_note'])) {
            $repo->upsertMinimal($symbol, ['_rate_note' => $payload['_rate_note']]);

            $this->release(180);
            return;
        }

        // Payload kosong/invalid → simpan placeholder
        if (empty($payload) || empty($payload['Symbol'] ?? null)) {
            $repo->upsertMinimal($symbol, ['_sync_error' => 'Empty/invalid payload']);
            // $this->fail(new \RuntimeException("Invalid payload for {$symbol}"));
            return;
        }

        // Payload OK → upsert penuh
        $repo->upsertFromAlphaPayload($symbol, $payload);

        // Log::info("Upsert overview untuk {$symbol}");
    }
}

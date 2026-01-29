<?php

namespace App\Services;

use App\Models\MdSymbol;
use App\Repositories\MdSymbolRepository;
use App\Support\CsvStream;
use Illuminate\Support\Facades\DB;

class MdSymbolSyncService
{
    public function __construct(
        private AlphaVantageClient $client,
        private MdSymbolRepository $repo,
    ) {}

    /** Sync snapshot aktif (terbaru) */
    public function syncActive(): array
    {
        $path = $this->client->downloadListingStatus('active');

        $added = 0;
        $updated = 0;
        $unchanged = 0;

        DB::beginTransaction();
        try {
            foreach (\App\Support\CsvStream::read($path) as $row) {
                if (empty($row['symbol'])) continue;

                $res = $this->repo->upsertFromListing($row);
                if ($res['added']) {
                    $added++;
                } elseif (!empty($res['changed'])) {
                    $updated++;      // hanya naik kalau memang ada kolom yang berubah
                } else {
                    $unchanged++;    // baris existing tapi identik
                }
            }
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        return compact('added', 'updated', 'unchanged');
    }


    /** Tandai delisted berdasarkan snapshot tanggal tertentu (YYYY-MM-DD) */
    public function syncDelistedByDate(string $date): int
    {
        $path = $this->client->downloadListingStatus('delisted', $date);
        $marked = 0;

        DB::beginTransaction();
        try {
            foreach (CsvStream::read($path) as $row) {
                if (empty($row['symbol'])) continue;

                $sym = MdSymbol::where([
                    'exchange' => $row['exchange'] ?? null,
                    'symbol'   => $row['symbol'],
                ])->first();

                if ($sym) {
                    $this->repo->markDelisted($sym, $row['delistingDate'] ?? null);
                    $marked++;
                }
            }
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
        return $marked;
    }
}

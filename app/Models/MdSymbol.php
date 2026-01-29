<?php

namespace App\Models;

use App\Models\falcon\MdLosersEtf;
use App\Models\falcon\Md52wHighEtf;
use Illuminate\Support\Facades\Log;
use App\Models\falcon\MdInsiderTrader;
use App\Models\falcon\MdMostActiveEtf;
use Illuminate\Database\Eloquent\Model;
use App\Models\falcon\MdUnusualVolumeEtf;

class MdSymbol extends Model
{
    // kasih tau laravel nama tabel sebenarnya
    protected $table = 'md_symbols';

    protected $fillable = [
        'symbol',
        'exchange',
        'name',
        'asset_type',
        'ipo_date',
        'delisting_date',
        'status',
        'currency',
        'sector',
        'industry',
    ];

    protected $casts = [
        'ipo_date'       => 'date',
        'delisting_date' => 'date',
    ];

    public function events()
    {
        return $this->hasMany(MdSymbolEvent::class, 'symbol_id');
    }


    /** ===== RELATION KE COMPANY OVERVIEW (match by symbol string) ===== */
    public function overview()
    {
        // foreignKey = kolom di company_overviews, localKey = kolom di md_symbols
        return $this->hasOne(CompanyOverview::class, 'symbol', 'symbol');
    }

     /** ===== Fungsi untuk mengambil Market Cap ===== */
    public function getMarketCap()
    {
        $overview = $this->overview()->first();  // Mengambil data pertama dari relasi CompanyOverview
    
        // Mengecek apakah data overview ada dan market_capitalization tersedia
        if ($overview && isset($overview->market_capitalization)) {
            return $overview->market_capitalization;  // Mengembalikan nilai market_capitalization
        }
    
        return null; // Jika tidak ada market_capitalization, kembalikan null
    }

    /** ===== SCOPES PRAKTIS ===== */
    public function scopeActive($q)
    {
        return $q->where('status', 'Active')->whereNull('delisting_date');
    }

    public function scopeType($q, string $type) // 'Stock' | 'ETF' | 'ALL'
    {
        return strtoupper($type) === 'ALL' ? $q : $q->where('asset_type', $type);
    }

    public function scopeExchanges($q, array $exchanges)
    {
        return empty($exchanges) ? $q : $q->whereIn('exchange', $exchanges);
    }

    /** ===== HELPER: ambil overview lokal, queue sync jika perlu ===== */
    public function getOverviewOrQueueSync(int $maxAgeHours = 24): ?array
    {
        $ov = $this->overview()->first();

        // Jika masih fresh, langsung pakai
        if ($ov && $ov->last_synced_at && $ov->last_synced_at->gt(now()->subHours($maxAgeHours))) {
            return $ov->toOverviewArray();
        }

        // Antrikan refresh (non-blocking); respons tetap pakai data lokal bila ada
        dispatch(new \App\Jobs\SyncCompanyOverviewJob($this->symbol))->onQueue('alpha');

        return $ov?->toOverviewArray();
    }

    /** ===== HELPER: paksa sync sekarang (hindari untuk traffic publik) ===== */
    public function syncOverviewNow(): ?array
    {
        try {
            /** @var \App\Repositories\Interfaces\CompanyOverviewRepositoryInterface $repo */
            $repo   = app(\App\Repositories\Interfaces\CompanyOverviewRepositoryInterface::class);
            $symbol = strtoupper($this->symbol);

            // ✅ kirim string, bukan array
            $payload = $repo->fetchOverview($symbol);

            if (isset($payload['_rate_note'])) {
                $row = $repo->upsertMinimal($symbol, ['_rate_note' => $payload['_rate_note']]);
                return $row?->toOverviewArray();
            }

            if (empty($payload)) {
                $row = $repo->upsertMinimal($symbol, ['_sync_error' => 'Empty payload']);
                return $row?->toOverviewArray();
            }

            // if (empty($payload) || empty($payload['Symbol'] ?? null)) {
            //     $row = $repo->upsertMinimal($symbol, ['_sync_error' => 'Empty or invalid payload']);
            //     return $row?->toOverviewArray();
            // }

            // ✅ sertakan $symbol sesuai interface
            $row = $repo->upsertFromAlphaPayload($symbol, $payload);
            return $row->toOverviewArray();
        } catch (\Throwable $e) {
            Log::warning("Sync overview failed for {$this->symbol}: {$e->getMessage()}");
            $repo ??= app(\App\Repositories\Interfaces\CompanyOverviewRepositoryInterface::class);
            $row = $repo->upsertMinimal($this->symbol, ['_sync_error' => $e->getMessage()]);
            return $row?->toOverviewArray();
        }
    }

    /**
     * Etf losers relation
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function etfLosers()
    {
        return $this->hasMany(MdLosersEtf::class, 'symbol_id');
    }

    /**
     * Many-to-Many relation between MdSymbol and MdMostActiveEtf.
     * Every symbol has many most active etf records.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function etfMostActive()
    {
        return $this->hasMany(MdMostActiveEtf::class, 'symbol_id');
    }

    /**
     * Many-to-Many relation between MdSymbol and MdUnusualVolumeEtf.
     * Every symbol has many unusual volume etf records.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function etfUnusualVolume()
    {
        return $this->hasMany(MdUnusualVolumeEtf::class, 'symbol_id');
    }

    /**
     * Get the 52-week high ETF data for the symbol.
     */
    public function etf52wHigh()
    {
        return $this->hasMany(Md52wHighEtf::class, 'symbol_id');
    }

    /**
     * Get the insider trader data for the symbol.
     */
    public function insiderTraders()
    {
        return $this->hasMany(MdInsiderTrader::class, 'symbol_id');
    }

}

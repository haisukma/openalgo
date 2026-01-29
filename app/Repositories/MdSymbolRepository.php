<?php

namespace App\Repositories;

use App\Models\MdSymbol;
use App\Models\MdSymbolEvent;

class MdSymbolRepository
{
    /** Bersihkan string kosong/null */
    private function clean(?string $v): ?string
    {
        if ($v === null) return null;
        $v = trim($v);
        return $v === '' ? null : $v;
    }

    /** Normalisasi tanggal ke format YYYY-MM-DD atau null */
    private function normalizeDate($v): ?string
    {
        if ($v === null) return null;
        $v = trim((string)$v);
        if ($v === '' || strcasecmp($v, 'null') === 0 || strcasecmp($v, 'n/a') === 0 || strcasecmp($v, 'na') === 0) {
            return null;
        }
        // terima YYYY-MM-DD atau YYYY/MM/DD, konversi ke YYYY-MM-DD
        if (preg_match('/^\d{4}[-\/]\d{2}[-\/]\d{2}$/', $v)) {
            return str_replace('/', '-', $v);
        }
        // format lain -> abaikan saja
        return null;
    }

    /** Upsert dari 1 baris CSV LISTING_STATUS. Return ['model'=>$m, 'added'=>bool, 'changed'=>array] */
    public function upsertFromListing(array $row): array
    {
        $symbol   = $this->clean($row['symbol']   ?? null);
        if (!$symbol) {
            // baris tidak valid (tanpa symbol)
            return ['model' => null, 'added' => false, 'changed' => []];
        }
        $exchange = $this->clean($row['exchange'] ?? null);

        $keys = [
            'exchange' => $exchange,
            'symbol'   => $symbol,
        ];

        $attrs = [
            'name'           => $this->clean($row['name']        ?? null),
            'asset_type'     => $this->clean($row['assetType']   ?? null),
            'ipo_date'       => $this->normalizeDate($row['ipoDate']       ?? null),
            'delisting_date' => $this->normalizeDate($row['delistingDate'] ?? null),
            'status'         => $row['status'] ?? 'Active',
            'currency'       => $this->clean($row['currency']    ?? null),
            'sector'         => $this->clean($row['sector']      ?? null),
            'industry'       => $this->clean($row['industry']    ?? null),
        ];

        $model = MdSymbol::where($keys)->first();

        if (!$model) {
            // INSERT
            $model = MdSymbol::create($keys + $attrs);

            MdSymbolEvent::create([
                'symbol_id'  => $model->id,
                'event_type' => 'ADD',
                'old_value'  => null,
                'new_value'  => $model->only(array_merge(['symbol', 'exchange'], array_keys($attrs))),
                'event_date' => now()->toDateString(),
            ]);

            return ['model' => $model, 'added' => true, 'changed' => []];
        }

        // UPDATE (hanya kolom yang berubah)
        $changed = [];
        foreach ($attrs as $k => $v) {
            if ($model->{$k} != $v) {
                $changed[$k] = [$model->{$k}, $v];
                $model->{$k} = $v;
            }
        }

        if ($changed) {
            $model->save();

            // contoh event khusus rename
            if (array_key_exists('name', $changed)) {
                MdSymbolEvent::create([
                    'symbol_id'  => $model->id,
                    'event_type' => 'RENAME',
                    'old_value'  => ['name' => $changed['name'][0]],
                    'new_value'  => ['name' => $changed['name'][1]],
                    'event_date' => now()->toDateString(),
                ]);
            }
        }

        return ['model' => $model, 'added' => false, 'changed' => $changed];
    }

    /** Tandai Delisted aman (idempoten) */
    public function markDelisted(MdSymbol $model, ?string $delistingDate = null): void
    {
        $date = $this->normalizeDate($delistingDate);

        if ($model->status === 'Delisted' && $model->delisting_date) {
            return;
        }

        $old = $model->toArray();
        $model->status = 'Delisted';
        if ($date) {
            $model->delisting_date = $date;
        }
        $model->save();

        MdSymbolEvent::create([
            'symbol_id'  => $model->id,
            'event_type' => 'DELIST',
            'old_value'  => $old,
            'new_value'  => $model->toArray(),
            'event_date' => now()->toDateString(),
        ]);
    }
}

<?php

namespace App\Repositories;

use App\Repositories\Interfaces\EtfMarketRepositoryInterface;
use App\Models\MdGainersEtf;
use App\Models\MdLosersEtf;
use App\Models\MdMostActiveEtf;
use App\Models\Md52wHighEtf;
use App\Models\Md52wLowEtf;
use App\Models\MdUnusualVolumeEtf;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EtfMarketRepository implements EtfMarketRepositoryInterface
{
    /**
     * Base query builder with common filters
     */
    protected function baseQuery($model, ?string $search)
    {
        $query = $model::with('symbol');

        if ($search) {
            $query->whereHas('symbol', function ($q) use ($search) {
                $q->where('symbol', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%");
            });
        }

        return $query;
    }

    public function getTopGainers(
        ?string $search,
        string $sort,
        string $dir,
        int $perPage
    ): LengthAwarePaginator {
        return $this->baseQuery(MdGainersEtf::class, $search)
            ->orderBy($sort, $dir)
            ->paginate($perPage);
    }

    public function getTopLosers(
        ?string $search,
        string $sort,
        string $dir,
        int $perPage
    ): LengthAwarePaginator {
        return $this->baseQuery(MdLosersEtf::class, $search)
            ->orderBy($sort, $dir)
            ->paginate($perPage);
    }

    public function getMostActive(
        ?string $search,
        string $sort,
        string $dir,
        int $perPage
    ): LengthAwarePaginator {
        return $this->baseQuery(MdMostActiveEtf::class, $search)
            ->orderBy($sort === 'change_pct' ? 'volume' : $sort, $dir)
            ->paginate($perPage);
    }

    public function get52WeekHigh(
        ?string $search,
        string $sort,
        string $dir,
        int $perPage
    ): LengthAwarePaginator {
        return $this->baseQuery(Md52wHighEtf::class, $search)
            ->orderBy($sort === 'change_pct' ? 'price' : $sort, $dir)
            ->paginate($perPage);
    }

    public function get52WeekLow(
        ?string $search,
        string $sort,
        string $dir,
        int $perPage
    ): LengthAwarePaginator {
        return $this->baseQuery(Md52wLowEtf::class, $search)
            ->orderBy($sort === 'change_pct' ? 'price' : $sort, $dir)
            ->paginate($perPage);
    }

    public function getUnusualVolume(
        ?string $search,
        string $sort,
        string $dir,
        int $perPage
    ): LengthAwarePaginator {
        $query = MdUnusualVolumeEtf::with('symbol')
            ->select('*')
            ->selectRaw('(volume / NULLIF(avg_volume, 0)) as volume_ratio');

        if ($search) {
            $query->whereHas('symbol', function ($q) use ($search) {
                $q->where('symbol', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%");
            });
        }

        // sort default ke volume_ratio
        if ($sort === 'volume') {
            $query->orderByDesc('volume_ratio');
        } else {
            $query->orderBy($sort, $dir);
        }

        return $query->paginate($perPage);
    }
}

@props([
    'symbol',
    'active' => 'overview',
    'sticky' => true,
    'offset' => 84,
])

@php
    $cfgItems = config('company_nav.items', []);
    $features = config('company_nav.features', []);

    $items = collect($cfgItems)
        ->filter(function ($it) use ($features) {
            if (!empty($it['feature'])) {
                return auth()->user()->can($it['key']) ?? false;
            }
            try {
                return auth()->user()->can($it['key']) ?? false;
            } catch (\Exception $e) {
                return false;
            }
        })
        ->map(function ($it) {
            if (!empty($it['children'])) {
                $it['children'] = collect($it['children'])
                    ->filter(function ($child) {
                        try {
                            return auth()->user()->can($child['key']) ?? false;
                        } catch (\Exception $e) {
                            return false;
                        }
                    })
                    ->values()
                    ->all();
            }
            return $it;
        })
        ->filter(function ($it) {
            if (!empty($it['children']) && count($it['children']) === 0) {
                return false;
            }
            return true;
        })
        ->values();

    $buildUrl = function ($it) use ($symbol) {
        if (!empty($it['route'])) {
            $params = $it['params'] ?? ['symbol' => $symbol];
            foreach ($params as $k => $v) {
                if ($v === ':symbol') $params[$k] = $symbol;
            }
            return route($it['route'], $params);
        }
        return '#';
    };

    $stickyStyle = $sticky ? "position:sticky; top:{$offset}px;" : '';
@endphp

<style>
.co-topnav {
    background: #fff;
    border-bottom: 1px solid #e9ecef;
    z-index: 200;
    transition: all .2s ease;
}
.co-topnav .nav {
    display: flex;
    flex-wrap: wrap;
    overflow-x: auto;
    gap: .5rem;
    padding: .5rem .25rem;
    white-space: nowrap;
}
.co-topnav .nav-link {
    display: inline-flex;
    align-items: center;
    gap: .4rem;
    color: #495057;
    padding: .45rem .75rem;
    border-radius: .65rem;
    position: relative;
    font-weight: 500;
}
.co-topnav .nav-link:hover { background: #f8f9fa; }
.co-topnav .nav-link.active {
    background: #fff3e0;
    color: #d17b00;
}
.co-dropdown {
    position: relative;
}
.co-floatmenu {
    display: none;
    position: static;
    background: #fff;
    border: 1px solid #dee2e6;
    border-radius: 10px;
    margin-top: .4rem;
    width: 100%;
    box-shadow: 0 4px 10px rgba(0,0,0,.05);
}
.co-floatmenu a {
    display: block;
    padding: .6rem 1rem;
    color: #333;
    text-decoration: none;
    white-space: normal;
}
.co-floatmenu a:hover {
    background: #f8f9fa;
}
.co-floatmenu a.active {
    background: #fff3e0;
    color: #d17b00;
    font-weight: 600;
}
.co-dropdown:hover .co-floatmenu {
    display: block;
}
</style>

<div class="co-topnav" style="{{ $stickyStyle }}">
    <nav class="nav nav-pills flex-nowrap">
        @foreach ($items as $it)
            @php
                $key = $it['key'] ?? '';
                $icon = $it['icon'] ?? 'ti ti-circle';
                $label = $it['label'] ?? ucfirst($key);
                $href = $buildUrl($it);
                $children = $it['children'] ?? [];

                $childKeys = collect($children)->pluck('key')->all();
                $on = $active === $key || in_array($active, $childKeys);
            @endphp

            @if (!empty($children))
                <div class="co-dropdown">
                    <a href="{{ $href }}" class="nav-link {{ $on ? 'active' : '' }}">
                        <i class="{{ $icon }}"></i> <span>{{ $label }}</span> <i class="ti ti-chevron-down"></i>
                    </a>
                    <div class="co-floatmenu">
                        @foreach ($children as $child)
                            @php
                                $childActive = $active === ($child['key'] ?? '');
                            @endphp
                            <a href="{{ $buildUrl($child) }}" class="{{ $childActive ? 'active' : '' }}">
                                {{ $child['label'] ?? 'Submenu' }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @else
                <a href="{{ $href }}" class="nav-link {{ $on ? 'active' : '' }}">
                    <i class="{{ $icon }}"></i> <span>{{ $label }}</span>
                </a>
            @endif
        @endforeach
    </nav>
</div>
<!doctype html>
@php
    $settings = settings();
@endphp
<html lang="en">

<head>
    @include('admin.head')
    @yield('styles')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body
    data-pc-preset="{{ !empty($settings['color_type']) && $settings['color_type'] == 'custom' ? 'custom' : $settings['accent_color'] }}"
    data-pc-sidebar-theme="light" data-pc-sidebar-caption="{{ $settings['sidebar_caption'] }}"
    data-pc-direction="{{ $settings['theme_layout'] }}" data-pc-theme="{{ $settings['theme_mode'] }}">

    <!-- [ Pre-loader ] start -->
    <div class="loader-bg">
        <div class="loader-track">
            <div class="loader-fill"></div>
        </div>
    </div>
    <!-- [ Pre-loader ] End -->

    <!-- [ Sidebar Menu ] start -->
    @include('admin.menu')
    <!-- [ Sidebar Menu ] end -->

    <!-- [ Header Topbar ] start -->
    @include('admin.header')
    <!-- [ Header ] end -->

    <!-- [ Main Content ] start -->
    <div class="pc-container">
        <div class="pc-content">
            <!-- [ breadcrumb ] start -->
            <div class="page-header">
                <div class="page-block">
                    <div class="row align-items-center">
                        <div class="col">
                            <div class="page-header-title">
                                <h5 class="m-b-10">@yield('page-title')</h5>
                            </div>
                        </div>
                        <div class="col-auto">
                            <ul class="breadcrumb">
                                @yield('breadcrumb')
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            <!-- [ breadcrumb ] end -->

            <!-- [ Main Content ] start -->
            @yield('content') {{-- Gunakan yield, bukan include --}}
            <!-- [ Main Content ] end -->
        </div>
    </div>

    <!-- [ Footer ] -->
    @include('admin.footer')

    @stack('scripts')


    <div class="modal fade" id="loadingModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content bg-white shadow-lg rounded-3 p-4 text-center"
                style="width: auto; display: inline-block; margin: auto;">
                <div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-3 mb-0">Loading, please wait...</p>
            </div>
        </div>
    </div>
@yield('scripts') {{-- Tambahkan ini agar script khusus halaman bisa jalan --}}
<script>
document.addEventListener("DOMContentLoaded", () => {
    const loadingModalEl = document.getElementById("loadingModal");
    if (!loadingModalEl) return;
    const loadingModal = new bootstrap.Modal(loadingModalEl, { backdrop: 'static', keyboard: false });

    let fromBFCache = false;

    window.addEventListener("pageshow", (event) => {
        const navType = performance.getEntriesByType("navigation")[0]?.type;
        fromBFCache = event.persisted || navType === "back_forward";
        if (fromBFCache) {
            console.log("✅ BFCache restore detected");
            loadingModal.hide();
        }
    });

    // Tampilkan modal hanya kalau bukan BFCache navigation
    window.addEventListener("beforeunload", (e) => {
        const navType = performance.getEntriesByType("navigation")[0]?.type;
        if (navType === "back_forward" || fromBFCache) return;
        loadingModal.show();
    });

    // Deteksi forward pertama (belum ada cache)
    window.addEventListener("popstate", () => {
        console.log("🔙 Navigation detected (back/forward)");
        loadingModal.hide();
    });

    // Klik link
    document.querySelectorAll("a").forEach(a => {
        a.addEventListener("click", e => {
            const href = a.getAttribute("href");
            if (!href || href.startsWith("#") ||
                a.hasAttribute("data-bs-toggle") ||
                a.target === "_blank" ||
                (a.closest(".pc-hasmenu") && !a.closest(".pc-submenu"))) return;

            loadingModal.show();
        });
    });

    // Submit form
    document.querySelectorAll("form").forEach(form => {
        form.addEventListener("submit", e => {
            if (form.classList.contains("no-loading")) return;
            loadingModal.show();
        });
    });
});
</script>


 <!--  Global Fetch Helper (otomatis bawa CSRF & cookie session) -->
    <script>
        window.csrfToken = document.querySelector('meta[name="csrf-token"]').content;

        async function csrfFetch(url, options = {}) {
            options.headers = Object.assign({
                "X-CSRF-TOKEN": window.csrfToken,
                "Content-Type": "application/json"
            }, options.headers || {});

            options.credentials = "same-origin"; // penting: kirim cookie session

            return fetch(url, options);
        }
    </script>

    <script>
        // Pastikan jQuery ada
        if (typeof jQuery === 'undefined') {
            console.error('jQuery belum dimuat!');
        }

        (function($) {
            $(function() {
                var $input = $('#searchTicker');
                var $table = $('#overviewTable');
                var $spinner = $('#searchSpinner');
                var initialHTML = $table.html(); // simpan isi awal (popular)
                var xhr = null; // simpan request aktif (biar bisa abort)
                var timer = null; // debounce

                var SEARCH_URL = @json(route('companyoverview.search'));
                var DETAIL_URL = @json(route('companyoverview.show', ':symbol'));

                function formatCap(n) {
                    if (!n || isNaN(n)) return '—';
                    var a = Math.abs(n);
                    if (a >= 1e12) return (n / 1e12).toFixed(2) + 'T';
                    if (a >= 1e9) return (n / 1e9).toFixed(2) + 'B';
                    if (a >= 1e6) return (n / 1e6).toFixed(2) + 'M';
                    return Number(n).toLocaleString();
                }

                function esc(s) {
                    return $('<div/>').text(s || '').html();
                }

                function hi(text, q) {
                    if (!q) return esc(text);
                    var re = new RegExp('(' + q.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'ig');
                    return esc(text).replace(re, '<mark>$1</mark>');
                }

                function detailUrl(symbol) {
                    return DETAIL_URL.replace(':symbol', encodeURIComponent(symbol));
                }

                function renderRows(items, q) {
                    if (!items || !items.length) {
                        $table.html(
                            '<tr><td colspan="4" class="text-center small text-muted">No results</td></tr>');
                        return;
                    }
                    var html = $.map(items, function(it) {
                        return '' +
                            '<tr data-symbol="' + esc(it.symbol) +
                            '" class="js-row" style="cursor:pointer">' +
                            '<td class="text-nowrap fw-semibold"><a href="' + esc(detailUrl(it
                                .symbol)) + '">' + hi(it.symbol, q) + '</a></td>' +
                            '<td class="fw-bold">' + hi(it.name, q) + '</td>' +
                            '<td class="fw-bold text-nowrap">' + esc(it.exchange) + '</td>' +
                            '<td>' + formatCap(it.market_cap) + '</td>' +
                            '</tr>';
                    }).join('');
                    $table.html(html);
                }

                function doSearch(q) {
                    if (xhr && xhr.readyState !== 4) {
                        xhr.abort();
                    }
                    $spinner.removeClass('d-none');
                    $table.html('<tr><td colspan="4" class="small text-muted">Loading…</td></tr>');

                    xhr = $.ajax({
                            url: SEARCH_URL,
                            method: 'GET',
                            dataType: 'json',
                            data: {
                                q: q,
                                limit: 10
                            },
                        })
                        .done(function(json) {
                            var items = (json && json.data) ? json.data : [];
                            renderRows(items, q);
                        })
                        .fail(function(jq, textStatus) {
                            if (textStatus !== 'abort') {
                                $table.html(
                                    '<tr><td colspan="4" class="small text-danger">Error fetching results</td></tr>'
                                );
                            }
                        })
                        .always(function() {
                            $spinner.addClass('d-none');
                        });
                }

                // Debounce input
                $input.on('input', function() {
                    var q = $.trim($input.val());
                    clearTimeout(timer);
                    timer = setTimeout(function() {
                        if (q.length === 0) {
                            // Kembalikan ke popular
                            $table.html(initialHTML);
                        } else {
                            doSearch(q);
                        }
                    }, 250);
                });

                // Klik baris → ke detail
                $(document).on('click', '#overviewTable tr.js-row', function() {
                    var symbol = $(this).data('symbol');
                    if (symbol) {
                        window.location.href = detailUrl(symbol);
                    }
                });

                // Enter → buka baris pertama hasil
                $input.on('keydown', function(e) {
                    if (e.key === 'Enter') {
                        var $first = $('#overviewTable tr.js-row').first();
                        if ($first.length) {
                            e.preventDefault();
                            var sym = $first.data('symbol');
                            if (sym) {
                                window.location.href = detailUrl(sym);
                            }
                        }
                    }
                });

                // Autofocus saat dropdown terbuka
                $('#searchDropdown').on('shown.bs.dropdown', function() {
                    setTimeout(function() {
                        $input.trigger('focus');
                    }, 80);
                });
            });
        })(jQuery);
    </script>

    <script>
        (function($) {
            $(function() {
                // ====== Konstanta & helper ======
                var STORAGE_KEY = 'co_recent_searches'; // localStorage key
                var RECENT_LIMIT = 8; // maksimal item

                function loadRecent() {
                    try {
                        var raw = localStorage.getItem(STORAGE_KEY);
                        var arr = raw ? JSON.parse(raw) : [];
                        if (!Array.isArray(arr)) return [];
                        return arr;
                    } catch (e) {
                        return [];
                    }
                }

                function saveRecentItem(item) {
                    // item: {symbol, name, exchange, url, ts}
                    var list = loadRecent();

                    // dedupe by symbol
                    list = list.filter(function(x) {
                        return (x.symbol || '').toUpperCase() !== (item.symbol || '').toUpperCase();
                    });
                    // push ke depan
                    list.unshift(item);
                    // limit
                    if (list.length > RECENT_LIMIT) list = list.slice(0, RECENT_LIMIT);

                    localStorage.setItem(STORAGE_KEY, JSON.stringify(list));
                }

                function clearRecent() {
                    localStorage.removeItem(STORAGE_KEY);
                    renderRecent(); // refresh UI
                }

                function removeRecentAt(idx) {
                    var list = loadRecent();
                    if (idx >= 0 && idx < list.length) {
                        list.splice(idx, 1);
                        localStorage.setItem(STORAGE_KEY, JSON.stringify(list));
                    }
                    renderRecent();
                }

                function esc(s) {
                    return $('<div/>').text(s || '').html();
                }

                // Render tabel recent
                function renderRecent() {
                    var list = loadRecent();
                    var $tbl = $('#recentTable');
                    if (!list.length) {
                        $tbl.html('<tr><td class="small text-muted">No recent searches</td></tr>');
                        return;
                    }
                    var rows = $.map(list, function(it, i) {
                        return '' +
                            '<tr class="js-recent" data-index="' + i + '" data-symbol="' + esc(it
                                .symbol) + '" style="cursor:pointer">' +
                            '<td class="text-nowrap fw-semibold">' + esc(it.symbol) + '</td>' +
                            '<td class="text-truncate">' + esc(it.name || '') + '</td>' +
                            '<td class="text-nowrap">' + esc(it.exchange || '') + '</td>' +
                            '<td class="text-end">' +
                            '<a href="' + esc(it.url || "#") +
                            '" class="btn btn-sm btn-link p-0 me-2 js-go">Open</a>' +
                            ' <button type="button" class="btn-del js-del" aria-label="Remove"></button>' +
                            '</td>' +
                            '</tr>';
                    }).join('');
                    $tbl.html(rows);
                }

                // ====== Integrasi dengan search yang sudah ada ======
                // Panggil ini SEBELUM redirect—baik saat klik baris hasil,
                // atau saat Enter pada hasil pertama.
                function recordAndGo(symbol, name, exchange, url) {
                    saveRecentItem({
                        symbol: symbol,
                        name: name,
                        exchange: exchange,
                        url: url,
                        ts: Date.now()
                    });
                    window.location.href = url;
                }

                // Hook: klik baris hasil utama (overviewTable)
                $(document).on('click', '#overviewTable tr.js-row', function(e) {
                    // kalau klik anchor di dalamnya, biarkan default
                    if ($(e.target).is('a')) return;

                    var $tr = $(this);
                    var symbol = $tr.data('symbol');
                    var tds = $tr.find('td');
                    var name = tds.eq(1).text().trim();
                    var exch = tds.eq(2).text().trim();
                    var url = tds.eq(0).find('a').attr('href'); // link detail yang sudah ada

                    if (symbol && url) {
                        e.preventDefault();
                        recordAndGo(symbol, name, exch, url);
                    }
                });

                // Hook: Enter untuk buka baris pertama hasil utama
                $('#searchTicker').on('keydown', function(e) {
                    if (e.key === 'Enter') {
                        var $first = $('#overviewTable tr.js-row').first();
                        if ($first.length) {
                            e.preventDefault();
                            var symbol = $first.data('symbol');
                            var tds = $first.find('td');
                            var name = tds.eq(1).text().trim();
                            var exch = tds.eq(2).text().trim();
                            var url = tds.eq(0).find('a').attr('href');
                            if (symbol && url) recordAndGo(symbol, name, exch, url);
                        }
                    }
                });

                // ====== Interaksi Recent ======
                // Klik "Open" di recent
                $(document).on('click', '#recentTable .js-go', function(e) {
                    e.preventDefault();
                    var $tr = $(this).closest('tr');
                    var i = parseInt($tr.data('index'), 10);
                    var list = loadRecent();
                    if (list[i] && list[i].url) {
                        // update posisi (move to top) karena dipakai lagi
                        saveRecentItem(list[i]);
                        window.location.href = list[i].url;
                    }
                });

                // Klik baris recent (selain tombol) → isi ke input & jalankan search
                $(document).on('click', '#recentTable tr.js-recent', function(e) {
                    if ($(e.target).is('.js-del, .js-go')) return; // biar tidak doble
                    var symbol = $(this).data('symbol');
                    if (symbol) {
                        $('#searchTicker').val(symbol).trigger('input');
                    }
                });

                // Hapus satu item recent
                $(document).on('click', '#recentTable .js-del', function() {
                    var $tr = $(this).closest('tr');
                    var i = parseInt($tr.data('index'), 10);
                    removeRecentAt(i);
                });

                // Clear all
                $('#btnClearRecent').on('click', function() {
                    clearRecent();
                });

                // Render recent saat dropdown dibuka
                $('#searchDropdown').on('shown.bs.dropdown', function() {
                    renderRecent();
                    setTimeout(function() {
                        $('#searchTicker').trigger('focus');
                    }, 80);
                });
            });
        })(jQuery);
    </script>
</body>
</html>

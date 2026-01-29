@extends('layouts.app')
@section('page-title')
    <h2>{{ __('Options Profit Calculator') }}</h2>
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Options Profit Calculator') }}</li>
@endsection

@section('content')
<div class="container" style="padding-top:30px;">
    <!-- <h2 class="font-weight-bold">Options Profit Calculator (Live)</h2> -->

    <div class="row">
        <div class="col-md-6">
            {{-- Pilih Ticker --}}
            <select name="ticker" id="ticker" class="form-control mb-3" onchange="autoFillPrice(this)">
                <option value="">Choose a Stock or ETF (optional)</option>
                @foreach($tickers as $ticker)
                    <option value="{{ $ticker }}">{{ $ticker }}</option>
                @endforeach
            </select>

            {{-- Options Type --}}
            <div class="form-group">
                <label>Options Type</label>
                <select name="option_type" id="option_type" class="form-control">
                    <option value="Call">Call</option>
                    <option value="Put">Put</option>
                </select>
            </div>

            {{-- Share Price --}}
            <div class="form-group">
                <label>Real Time---Share Price</label>
                <input type="text" id="share_price" value="0" class="form-control">
            </div>

            {{-- Option Price --}}
            <div class="form-group">
                <label>Option Price</label>
                <input type="text" id="option_price" value="10" class="form-control">
            </div>

            {{-- Strike Price --}}
            <div class="form-group">
                <label>Strike Price</label>
                <input type="text" id="strike_price" value="10" class="form-control">
            </div>

            {{-- Number of Contracts --}}
            <div class="form-group">
                <label>Number of Contracts</label>
                <input type="text" id="contracts" value="10" class="form-control">
                <small>Each contract = 100 shares</small>
            </div>
        </div>

        <div class="col-md-6">
            <div class="p-3" style="border:1px solid orange; background:#fff7e6;">
                <h5 class="text-orange font-weight-bold">Options Profit or Losses</h5>
                <div id="result-box">
                    <div class="text-center mt-2"># of Shares = Contracts X 100</div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function autoFillPrice(sel) {
    const ticker = sel.value;
    const priceInput = document.getElementById('share_price');

    if (!ticker) {
        priceInput.value = '';
        calculateOptions();
        return;
    }

    priceInput.value = 'Loading...';

    fetch(`/dividend/stock-price?ticker=${encodeURIComponent(ticker)}`)
        .then(res => res.json())
        .then(data => {
            if (data.success && data.price) {
                priceInput.value = data.price;
                calculateOptions(); // otomatis kalkulasi setelah harga muncul
            } else {
                alert('Gagal mengambil harga saham: ' + (data.message || 'Unknown error'));
                priceInput.value = '';
                calculateOptions();
            }
        })
        .catch(err => {
            console.error(err);
            alert('Gagal mengambil harga saham.');
            priceInput.value = '';
            calculateOptions();
        });
}

// Fungsi kalkulasi options secara live dengan keterangan lengkap
function calculateOptions() {
    const sharePrice = parseFloat(document.getElementById('share_price').value) || 0;
    const strikePrice = parseFloat(document.getElementById('strike_price').value) || 0;
    const optionPrice = parseFloat(document.getElementById('option_price').value) || 0;
    const contracts = parseInt(document.getElementById('contracts').value) || 0;

    const totalShares = contracts * 100;
    const totalValue = sharePrice * totalShares;
    const totalStrike = strikePrice * totalShares;
    const totalCost = optionPrice * totalShares;
    const totalProfit = totalValue - totalStrike - totalCost;

    // Keterangan lengkap seperti contoh
    document.getElementById('result-box').innerHTML = `
        <div>${totalShares} Shares = ${contracts} Contracts X 100</div>
        <div class="row mt-3 text-center">
            <div class="col">
                <div>Share Price<br>X<br>Total Shares</div>
                <div>$${sharePrice} × ${totalShares} = <strong>$${totalValue.toLocaleString()}</strong></div>
            </div>
            <div class="col">−</div>
            <div class="col">
                <div>Strike Price<br>X<br>Total Shares</div>
                <div>$${strikePrice} × ${totalShares} = <strong>$${totalStrike.toLocaleString()}</strong></div>
            </div>
            <div class="col">−</div>
            <div class="col">
                <div>Option Price<br>X<br>Total Shares</div>
                <div>$${optionPrice} × ${totalShares} = <strong>$${totalCost.toLocaleString()}</strong></div>
            </div>
        </div>
        <div class="mt-3 h4 text-center">$${totalProfit.toLocaleString()} In the Money</div>
        <p class="mt-2">
            At expiration, your options could be worth $${totalValue.toLocaleString()} for a total gain of $${totalProfit.toLocaleString()}.
            Options profit is calculated by subtracting the strike price and option price from the current share price and multiplying by the number of contracts (100 shares per contract).
        </p>
    `;
}

// Event listener untuk live update saat user ubah input
['share_price','strike_price','option_price','contracts'].forEach(id => {
    document.getElementById(id).addEventListener('input', calculateOptions);
});

// Kalkulasi pertama saat halaman load
calculateOptions();
</script>
@endsection

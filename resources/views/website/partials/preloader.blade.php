<div id="preloader" class="preloader">
    <div class="animation-preloader">
        <div class="spinner"></div>
        <div class="txt-loading">
            @foreach(['O','P','E','N','A','L','G','O'] as $letter)
            <span data-text-preloader="{{ $letter }}" class="letters-loading">{{ $letter }}</span>
            @endforeach
        </div>
        <p class="text-center">Loading...</p>
    </div>
    <div class="loader">
        <div class="row">
            @foreach(range(1,4) as $i)
            <div class="col-3 loader-section {{ $i <= 2 ? 'section-left' : 'section-right' }}">
                <div class="bg"></div>
            </div>
            @endforeach
        </div>
    </div>
</div>
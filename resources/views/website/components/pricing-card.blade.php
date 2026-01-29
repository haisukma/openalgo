@props(['plan', 'price', 'period', 'features', 'buttonClass' => 'theme-btn style5'])

<div class="pricing-card style1">
    <div class="pricing-card-header">
        <h6>{{ $plan }}</h6>
        <div class="price-wrapper">
            <span class="price">${{ $price }}</span> 
            <span class="text"> / Per {{ $period }}</span>
        </div>
        <p class="text">There are many variations of passages of Lorem Ipsum available, but the majority</p>
    </div>
    <div class="pricing-card-body">
        <ul class="checklist">
            @foreach($features as $feature)
            <li>{!! $feature !!}</li>
            @endforeach
        </ul>
    </div>
    <a class="{{ $buttonClass }}" href="pricing.html">Get You Free plan</a>
</div>
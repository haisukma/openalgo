<section class="pricing-section-3 section-padding fix" style="background-image: url('{{ asset('assets/niotech/images/pricing-bg.jpg') }}');" id="pricing">
    <div class="container">
        <div class="section-title text-center mxw-685 mx-auto">
            <div class="subtitle wow fadeInUp">
                {{ __('Pricing Plan') }} 
                <img src="{{ asset('assets/niotech/images/icon/fireIcon.svg') }}" alt="icon">
            </div>
            <h2 class="title wow fadeInUp" data-wow-delay=".3s">
                {{ __('Choose The Plans That Suits You!') }}
            </h2>
            <p class="text wow fadeInUp" data-wow-delay=".5s">
                {{ __('Access AI-powered market insights and advanced tools tailored to every level of trader.') }}
            </p>
        </div>
        <div class="pricing-wrapper style1">
            <div class="tab-section d-flex justify-content-center align-items-center">
                <ul class="nav nav-pills mb-3" id="pills-tab" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="pills-monthly-tab" data-bs-toggle="pill" data-bs-target="#pills-monthly" type="button" role="tab" aria-controls="pills-monthly" aria-selected="true">
                            {{ __('Monthly') }}
                        </button>
                    </li>
                </ul>
            </div>
            <div class="tab-content" id="pills-tabContent">
                <div class="tab-pane fade active show" id="pills-monthly" role="tabpanel" aria-labelledby="pills-monthly-tab">
                    <div class="row gy-5">
                    @foreach ($plans as $plan)
                        <div class="col-xl-4 col-md-6">
                            <div class="pricing-card style1">
                                <div class="pricing-card-header">
                                    <h6>
                                        {{ $plan->plan_name }}
                                    </h6>

                                    <div class="price-wrapper d-flex align-items-end">
                                        <span class="price-old">
                                        @if(!$plan->is_free)
                                            {{ subscriptionPaymentSettings()['CURRENCY_SYMBOL'] }} {{ $plan->price }}
                                        @endif
                                        </span>
                                        <span class="price-new">
                                            {{ subscriptionPaymentSettings()['CURRENCY_SYMBOL'] }} {{ $plan->price_discount }}
                                        </span>
                                        <span class="text"> {{ __(' / Per Month') }}</span>
                                    </div>

                                    <p class="text">
                                        {{ __('With a 1-yr term. You pay') }} {{ subscriptionPaymentSettings()['CURRENCY_SYMBOL'] }} {{ $plan->price_discount }} {{ __('today') }}.
                                    </p>
                                </div>

                                <div class="pricing-card-body">
                                    <ul class="checklist">
                                        @foreach($plan->MembershipPlanDetail as $feature)
                                            @if ($feature->features)
                                                <span class="d-block">
                                                    <i class="fas fa-check-circle {{ $feature->status == 1 ? 'icon-light-green' : 'icon-light-grey' }}"></i>
                                                    {{ $feature->features->feature_name }}
                                                </span>
                                            @endif
                                        @endforeach
                                    </ul>
                                </div>

                                <a class="theme-btn style5" href="{{ route('register') }}">
                                    {{ __('Get Your Plan') }}
                                </a>
                            </div>
                        </div>
                    @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

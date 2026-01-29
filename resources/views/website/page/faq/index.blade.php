@extends('website.app')

@section('title', 'OpenAlgo AI - Frequently Asked Questions')

@section('content')
<section class="faq-section section-padding fix">
    <div class="faq-container-wrapper style2">
        <div class="container">
            <div class="faq-wrapper style2">
                <div class="row gy-5 gx-100">
                    <div class="col-xl-6">
                        <div class="faq-thumb">
                            <img src="{{ settings()['faq_background_image'] ? asset('storage/' . settings()['faq_background_image']) : asset('assets/niotech/images/faq/faqThumb3_1.png') }}" alt="thumb">
                        </div>
                    </div>
                    <div class="col-xl-6">
                        <div class="faq-content style1 mt-0">
                            <div class="faq-accordion">
                                <div class="accordion" id="accordion">
                                    @foreach($results as $result)
                                        <div class="accordion-item mb-3 wow fadeInUp" data-wow-delay=".3s">
                                            <h5 class="accordion-header">
                                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq-{{ $result->id }}" aria-expanded="true" aria-controls="faq-{{ $result->id }}">
                                                    {{ $result->question }}
                                                </button>
                                            </h5>
                                            <div id="faq-{{ $result->id }}" class="accordion-collapse collapse" data-bs-parent="#accordion">
                                                <div class="accordion-body">
                                                    {{ $result->description }}
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

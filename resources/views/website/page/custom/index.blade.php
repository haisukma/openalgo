@extends('website.app')

@section('title', 'OpenAlgo AI - Frequently Asked Questions')

@section('content')
<div class="breadcumb-section fix">
    <div class="breadcumb-container-wrapper" data-bg-src="{{ asset('assets/niotech/images/bg/breadcumgBg.png') }}">
        <div class="container">
            <div class="shape1"><img src="{{ asset('assets/niotech/images/shape/breadCumbShape1_1.png') }}" alt="shape"></div>
            <div class="shape2"><img src="{{ asset('assets/niotech/images/shape/breadCumbShape1_2.png') }}" alt="shape"></div>
            <div class="breadcumb-wrapper">
                <div class="page-heading">
                    <h1>{{ $page->title }}</h1>
                    <div class="links">
                        <a href="{{ route('website.home') }}">{{ __('Home') }}<span class="slash">/</span></a>{{ $page->title }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<section class="news-standard section-padding fix">
    <div class="container">
        <div class="news-details-area">
            <div class="row g-5">
                <div class="col-12 col-lg-12">
                    <div class="blog-post-details">
                        <div class="single-blog-post">
                            <div class="post-content">
                                {!! $page->content !!}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

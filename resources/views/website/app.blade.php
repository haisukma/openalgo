<!DOCTYPE html>
<html lang="en">
@php
    $settings = settings();
@endphp
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="author" content="Gramentheme">
    <meta name="description" content="Niotech - App Landing HTML Template">
    <title>@yield('title', __('OpenAlgo AI'))</title>

    @include('website.partials.styles')
</head>
<body>
    @include('website.partials.preloader')
    @include('website.partials.mouse-cursor')
    @include('website.partials.back-to-top')
    @include('website.partials.offcanvas')
    @include('website.partials.header')
    @include('website.partials.search-area')

    <main>
        @yield('content')
    </main>

    @include('website.partials.footer')
    @include('website.partials.scripts')
</body>
</html>
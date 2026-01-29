@extends('layouts.app')

@section('page-title')
{{ __('Create Page') }}
@endsection

@section('breadcrumb')
<ul class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ route('pages.index') }}">{{ __('List Pages') }}</a></li>
</ul>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-body">
                {!! $page->content !!}
            </div>
        </div>
    </div>
</div>
@endsection

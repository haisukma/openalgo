@extends('layouts.app')

@section('page-title')
{{ __('Detail Feature Membership') }} {{ $result->plan_name }}
@endsection

@section('breadcrumb')
<ul class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ route('admin.plan.membership.index') }}">{{ __('Plan Membership') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Detail Plan Membership') }}</li>
</ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card table-card">
                <div class="card-body pt-0">
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover advance-datatable">
                            <thead>
                                <tr>
                                    <th width="5%">{{ __('#') }}</th>
                                    <th>{{ __('Feature Name') }}</th>
                                    <th>{{ __('Status') }}</th>
                                    <th>{{ __('description') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $no = 1; @endphp
                                @foreach($result->MembershipPlanDetail as $detail)
                                    @if($detail->features && $detail->features->is_active)
                                        <tr>
                                            <td>{{ $no++ }}</td>
                                            <td>{{ $detail->features->feature_name }}</td>
                                            <td>{{ $detail->status ? 'Active' : 'Inactive' }}</td>
                                            <td>{{ $detail->description ?? 'No description' }}</td>
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
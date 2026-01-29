@extends('layouts.app')

@section('page-title')
{{ __('Edit Subscription Plan') }}
@endsection

@section('breadcrumb')
<ul class="breadcrumb mb-0">
    <li class="breadcrumb-item">
        <a href="{{ route('dashboard') }}">
            {{ __('Dashboard') }}
        </a>
    </li>
    <li class="breadcrumb-item">
        <a href="{{ route('member.admin.index') }}">{{ __('Account Member') }}</a>
    </li>
    <li class="breadcrumb-item active">
        <a href="#"> {{ __('Edit Subscription') }}</a>
    </li>
</ul>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <form action="{{ route('member.admin.update.plane', ['user_id' => $user_id, 'member_id' => $id]) }}" method="POST">
                @method('PUT')
                @csrf

                <div class="card-header d-flex justify-content-start align-items-center gap-2">
                    <a href="{{ route('member.admin.show',$user_id) }}" class="btn btn-dark">
                        <i data-feather="chevrons-left"></i>
                        {{ __('Back') }}
                    </a>
                    <button type="submit" class="btn btn-secondary">
                        <i data-feather="rotate-cw"></i>
                        {{ __('Change') }}
                    </button>
                </div>

                <div class="card-body">
                    <div class="row">
                        <div class="form-group col-md-4">
                            <label for="plan_id" class="form-label">{{ __('Upgrade / Downgrade Plan') }}</label>
                            <select name="plan_id" id="plan_id" class="form-control hidesearch basic-select @error('plan_id') is-invalid @enderror">
                                @foreach ($plans as $key => $value)
                                    <option value="{{ $key }}" {{ old('plan_id', $membership->plan_id) == $key ? 'selected' : '' }}>
                                        {{ $value }}
                                    </option>
                                @endforeach
                            </select>

                            @error('plan_id')
                            <small class="text-danger d-block mt-1">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="form-group col-md-4">
                            <label for="start_date" class="form-label">{{ __('Start Date') }}</label>
                            <input type="date" name="start_date" id="start_date" class="form-control"
                                value="{{ old('start_date', $membership->start_date) }}" required readonly>
                            @error('start_date')
                            <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group col-md-4">
                            <label for="expiry_date" class="form-label">{{ __('Expiry Date') }}</label>
                            <input type="date" name="expiry_date" id="expiry_date" class="form-control"
                                value="{{ old('expiry_date', $membership->expiry_date) }}" required readonly>
                            @error('expiry_date')
                            <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

            </form>
        </div>
    </div>
</div>
@endsection
@push('script-page')
<script>
    $(document).ready(function() {
        $(document).on('change', '#plan_id', function() {
            var plan_id = $('#plan_id').val();
            $.ajax({
                url: "{{ route('getDurations') }}"
                , type: "GET"
                , data: {
                    plan_id: plan_id
                },
                success: function(data) {

                    var duration = parseInt(data.duration, 10);
                    var start_date = $('#start_date').val();
                    let startDate = new Date(start_date);

                    if (isNaN(startDate.getTime())) {
                        console.error(
                            "Invalid date format. Please provide a valid date.");
                    } else if (isNaN(duration)) {
                        console.error(
                            "Invalid duration format. Please provide a valid number."
                        );
                    } else {
                        startDate.setMonth(startDate.getMonth() + duration);
                        const year = startDate.getFullYear();
                        const month = String(startDate.getMonth() + 1).padStart(2, '0');
                        const day = String(startDate.getDate()).padStart(2, '0');
                        const formattedEndDate = `${year}-${month}-${day}`;
                        $('#expiry_date').val(formattedEndDate);
                    }
                }
            , });
        });
    });

</script>
@endpush
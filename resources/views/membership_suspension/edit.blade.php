@extends('layouts.app')

@section('styles')
<link rel="stylesheet" href="{{ asset('css/litepicker.css') }}">
<link rel="stylesheet" href="{{ asset('css/custom-litepicker.css') }}">
@endsection

@section('page-title')
{{ __('Update Membership Suspension') }}
@endsection

@section('breadcrumb')
<ul class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ route('membership-suspension.index') }}">{{ __('Membership Suspension') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Update Membership Suspension') }}</li>
</ul>
@endsection

@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <form action="{{ route('membership-suspension.update', $membershipSuspension->id) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="card-header d-flex justify-content-start align-items-center gap-2">
                    <a href="{{ route('membership-suspension.index') }}" class="btn btn-dark">
                        <i data-feather="chevrons-left"></i>
                        {{ __('Back') }}
                    </a>
                    <button type="submit" class="btn btn-secondary">
                        <i data-feather="edit"></i>
                        {{ __('Edit') }}
                    </button>
                </div>

                <div class="card-body">
                    <div class="row">
                        <div class="form-group col-md-3">
                            <label for="member_id" class="form-label">Member</label>
                            <select name="member_id" id="member_id" class="basic-select form-control @error('member_id') is-invalid @enderror">
                                @foreach($member as $id => $name)
                                <option value="{{ $id }}" {{ old('member_id', $membershipSuspension->member_id) == $id ? 'selected' : '' }}>{{ $name }}</option>
                                @endforeach
                            </select>
                            @error('member_id')
                            <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="form-group col-md-3">
                            <label for="start_date" class="form-label">Start Date</label>
                            <input type="text" name="start_date" id="start_date" class="form-control @error('start_date') is-invalid @enderror" value="{{ old('start_date', $membershipSuspension->start_date) }}" autocomplete="off" readonly>
                            @error('start_date')
                            <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="form-group col-md-3">
                            <label for="end_date" class="form-label">End Date</label>
                            <input type="text" name="end_date" id="end_date" class="form-control @error('end_date') is-invalid @enderror" value="{{ old('end_date', $membershipSuspension->end_date) }}" autocomplete="off" readonly>
                            @error('end_date')
                            <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="form-group col-md-3">
                            <label for="status" class="form-label">Status</label>
                            <select name="status" id="status" class="form-control basic-select @error('status') is-invalid @enderror">
                                <option value="" disabled {{ old('status', $membershipSuspension->status) == '' ? 'selected' : '' }}>Select Status</option>
                                <option value="Rejected" {{ old('status', $membershipSuspension->status) == 'Rejected' ? 'selected' : '' }}>Rejected</option>
                                <option value="Approved" {{ old('status', $membershipSuspension->status) == 'Approved' ? 'selected' : '' }}>Approved</option>
                                <option value="Permanent" {{ old('status', $membershipSuspension->status) == 'Permanent' ? 'selected' : '' }}>Permanent</option>
                                <option value="Pending" {{ old('status', $membershipSuspension->status) == 'Pending' ? 'selected' : '' }}>Pending</option>
                            </select>
                            @error('status')
                            <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="form-group col-md-12">
                            <label for="reason" class="form-label">Reason</label>
                            <textarea name="reason" id="reason" rows="2" class="form-control @error('reason') is-invalid @enderror">{{ old('reason', $membershipSuspension->reason) }}</textarea>
                            @error('reason')
                            <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
@section('scripts')
<script src="{{ asset('js/litepicker.js') }}"></script>
<script>
document.addEventListener("DOMContentLoaded", () => {
  const config = {
    singleMode: true,
    format: 'YYYY-MM-DD',
    dropdowns: {
      months: true,
      years: true,
      colorYears: true,
      minYear: 1900,
      maxYear: new Date().getFullYear() + 5
    }
  };

  ['start_date', 'end_date'].forEach(id => {
    const el = document.getElementById(id);
    if (el) new Litepicker({ element: el, ...config });
  });
});
</script>
@endsection
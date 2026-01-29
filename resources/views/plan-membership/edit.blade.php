@extends('layouts.app')

@section('page-title')
{{ __('Edit Plan Membership') }}
@endsection

@section('breadcrumb')
<ul class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ route('admin.plan.membership.index') }}">{{ __('Plan Membership') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Edit Plan Membership') }}</li>
</ul>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <form action="{{ route('admin.plan.membership.update', $result->id) }}" method="POST">
                @method('PUT')
                @csrf

                <div class="card-header d-flex justify-content-start align-items-center gap-2">
                    <a href="{{ route('admin.plan.membership.index') }}" class="btn btn-dark">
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
                            <label for="plan_name" class="form-label">{{ __('Plan Name') }}</label>
                            <input type="text" name="plan_name" id="plan_name" class="form-control @error('plan_name') is-invalid @enderror" value="{{ old('plan_name', $result->plan_name) }}" autocomplete="off" autofocus>
                            @error('plan_name')
                            <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="form-group col-md-3">
                            <label for="price" class="form-label">{{ __('Price') }}</label>
                            <input type="number" name="price" id="price" class="form-control @error('price') is-invalid @enderror" value="{{ old('price',$result->price) }}" autocomplete="off" step="0.01" min="0">
                            @error('price')
                            <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="form-group col-md-3">
                            <label for="percent_discount" class="form-label">{{ __('Percent Discount (%)') }}</label>
                            <input type="number" name="percent_discount" id="percent_discount" class="form-control @error('percent_discount') is-invalid @enderror" value="{{ old('percent_discount',$result->percent_discount) }}" autocomplete="off"  step="0.01" min="0">
                            @error('percent_discount')
                            <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="form-group col-md-3">
                            <label for="price_discount" class="form-label">{{ __('Price Discount') }}</label>
                            <input type="number" name="price_discount" id="price_discount" class="form-control @error('price_discount') is-invalid @enderror" value="{{ old('price_discount',$result->price_discount) }}" autocomplete="off"  step="0.01" min="0" readonly>
                            @error('price_discount')
                            <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="form-group col-md-3">
                            <label for="qty" class="form-label">{{ __('QTY') }}</label>
                            <input type="number" name="qty" id="qty" class="form-control @error('qty') is-invalid @enderror" value="{{ old('qty',$result->qty) }}" autocomplete="off">
                            @error('qty')
                            <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="form-group col-md-3">
                            <label for="duration" class="form-label">{{ __('Duration') }}</label>
                                <select name="duration" id="duration" class="form-control basic-select @error('duration') is-invalid @enderror">
                                    <option value="" disabled {{ old('duration', $result->duration) == '' ? 'selected' : '' }}>{{ __('Select Duration') }}</option>
                                    <option value="Month" {{ old('duration', $result->duration) == 'Month' ? 'selected' : '' }}>{{ __('Month') }}</option>
                                    <option value="Year" {{ old('duration', $result->duration) == 'Year' ? 'selected' : '' }}>{{ __('Year') }}</option>
                                </select>
                            @error('duration')
                            <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="form-group col-md-3">
                            <label for="type_plan" class="form-label">{{ __('Type Plan') }}</label>
                            <select name="type_plan" id="type_plan" class="form-control basic-select @error('type_plan') is-invalid @enderror">
                                <option value="" disabled {{ old('type_plan', $result->is_free) == '' ? 'selected' : '' }}>{{ __('Select Type Plan') }}</option>
                                <option value="1" {{ old('type_plan', $result->is_free) == '1' ? 'selected' : '' }}>{{ __('Free') }}</option>
                                <option value="0" {{ old('type_plan', $result->is_free) == '0' ? 'selected' : '' }}>{{ __('Paid') }}</option>
                            </select>
                            @error('type_plan')
                            <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="form-group col-md-3">
                            <label for="plan_order" class="form-label">{{ __('Plan Order') }}</label>
                            <input type="number" name="plan_order" id="plan_order" class="form-control @error('plan_order') is-invalid @enderror" value="{{ old('plan_order', $result->plan_order) }}" autocomplete="off">
                            @error('plan_order')
                            <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="form-group col-md-12">
                            <label for="plan_description" class="form-label">{{ __('Plan Description') }}</label>
                            <textarea name="plan_description" id="plan_description" rows="2" class="form-control @error('plan_description') is-invalid @enderror">{{ old('plan_description',$result->plan_description) }}</textarea>
                            @error('plan_description')
                            <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="form-group col-md-12">
                            <div class="row">
                                <div class="col-12">
                                    @php
                                        $groupedPermissions = $permissionList->groupBy('module.module_name');
                                    @endphp

                                    @foreach ($groupedPermissions as $moduleName => $permissions)
                                        <div class="mb-3">
                                            <h4 class="fw-bold text-primary mb-2">{{ $loop->iteration }}. {{ $moduleName }}</h4>
                                            <div class="row mb-2">
                                                @foreach ($permissions as $permission)
                                                    <div class="form-check form-check-inline col-md-3">
                                                        <input class="form-check-input @error('user_permission') is-invalid @enderror" type="checkbox" name="user_permission[]" id="{{ $permission->module->id }}_permission{{ $permission->id }}" value="{{ $permission->id }}" 
                                                            {{ in_array($permission->id, old('user_permission', $assignPermission)) ? 'checked' : '' }}>
                                                        <label class="form-check-label" for="{{ $permission->module->id }}_permission{{ $permission->id }}">
                                                            {{ $permission->permission }}
                                                        </label>
                                                    </div>
                                                @endforeach
                                            </div>
                                            <hr>
                                        </div>
                                    @endforeach
                                </div>
                                @error('user_permission')
                                    <div class="invalid-feedback d-block">
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const priceInput = document.getElementById('price');
    const percentDiscountInput = document.getElementById('percent_discount');   
    const priceDiscountInput = document.getElementById('price_discount');

    const calculatePriceDiscount = () => {
        const price = parseFloat(priceInput.value) || 0;
        const percentDiscount = parseFloat(percentDiscountInput.value) || 0;

        percentDiscountInput.classList.remove('is-invalid');
        if (percentDiscount < 0 || percentDiscount > 100) {
            priceDiscountInput.value = '';
            percentDiscountInput.classList.add('is-invalid');
            return;
        }

        const discountAmount = (price * percentDiscount) / 100;
        priceDiscountInput.value = discountAmount.toFixed(2);
    };

    priceInput.addEventListener('input', calculatePriceDiscount);
    percentDiscountInput.addEventListener('input', calculatePriceDiscount);
});
</script>   
@endsection
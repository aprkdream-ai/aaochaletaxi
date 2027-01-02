@php use App\Support\Money; @endphp
<div class="card panel-card mb-3"><div class="card-body text-center py-4">
    <span class="paid-tick"><x-icon name="check-lg" /></span>
    <div class="fs-4 fw-bold mt-2">{{ __('Trip finished') }}</div>
    <div class="text-muted-2">{{ __('Payment done. Nothing more to take from the customer.') }}</div>
    <a href="{{ route('driver.home') }}" class="btn btn-ink btn-lg w-100 mt-3">{{ __('See next trip') }}</a>
</div></div>

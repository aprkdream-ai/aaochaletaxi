<x-layouts.panel :title="__('Edit contract')" panel="operator">
    <x-page-header :title="__('Edit contract')" :subtitle="$contract->company->name"><a href="{{ route('operator.contracts.show', $contract) }}" class="btn btn-light"><x-icon name="arrow-left" />{{ __('Back') }}</a></x-page-header>
    <form method="POST" action="{{ route('operator.contracts.update', $contract) }}" data-loading novalidate class="mx-auto" style="max-width: 860px">@csrf @method('PUT')
        <div class="card panel-card mb-3"><div class="card-header">{{ __('Company') }}</div><div class="card-body">@include('operator.contracts._company-fields', ['company' => $contract->company])</div></div>
        @include('operator.contracts._contract-fields')
        <button class="btn btn-primary btn-lg w-100"><x-icon name="check2-circle" />{{ __('Save changes') }}</button>
    </form>
</x-layouts.panel>

{{-- Contract vehicle: today (or a missed day) in one tap. $row, $day, $log, $last, $missed --}}
@php
    use App\Support\ContractOptions;
    $needs = $row->needs(); $id = 'd'.$row->id.$day->format('md'); $mine = old('_day') === $id;
    $required = $needs === 'quantity' || ($needs === 'meter' && \App\Services\Contracts\DayLogService::meterRequired($row));
    $errs = $mine ? $errors->getBag('daylog')->all() : [];
    $val = fn ($f, $v) => $mine ? old($f) : ($v !== null ? (float) $v : '');
@endphp
<form method="POST" action="{{ route('driver.day.store', $row->id) }}" enctype="multipart/form-data" data-loading novalidate class="card panel-card mb-3 day-card"
      x-data="{ s: @js($mine ? old('status', '') : ($log->status ?? '')), edit: {{ $log && ! $mine ? 'false' : 'true' }}, more: {{ $mine && $errs ? 'true' : 'false' }} }">@csrf
    <input type="hidden" name="date" value="{{ $day->toDateString() }}"><input type="hidden" name="_day" value="{{ $id }}">
    <div class="card-body">
        <div class="d-flex align-items-center gap-2 mb-1"><b class="fs-5 me-auto">{{ $row->vehicle->displayRegistration() }}</b><span class="badge-soft {{ $day->isToday() ? 'info' : 'warn' }}">{{ $day->isToday() ? __('Today') : $day->translatedFormat('d M, l') }}</span></div>
        <div class="small text-muted-2 mb-3">{{ $row->contract->company->name }}@if ($row->contract->site) · {{ $row->contract->site }}@endif</div>
        @if ($log && ! $mine)
            <div class="d-flex align-items-center gap-3" x-show="! edit"><span class="paid-tick" style="width:2.6rem;height:2.6rem;font-size:1.4rem"><x-icon name="check-lg" /></span><span class="me-auto"><b class="d-block">{{ ContractOptions::statuses()[$log->status] }}@if ($log->meter_end !== null) · {{ ContractOptions::num($log->metered()) }} {{ $row->unitLabel() }}@elseif ($log->quantity !== null) · {{ ContractOptions::num($log->quantity) }} {{ $row->unitLabel() }}@endif</b><span class="small text-muted-2">{{ __('Saved') }}</span></span><button type="button" class="btn btn-sm btn-light border" @click="edit = true">{{ __('Change') }}</button></div>
        @endif
        <div x-show="edit" @if ($log && ! $mine) x-cloak @endif>
            <div class="fw-bold mb-2">{{ $day->isToday() ? __('What did the vehicle do today?') : __('What did the vehicle do on this day?') }}</div>
            @foreach ($errs as $e)<div class="alert alert-danger py-2 rounded-3">{{ $e }}</div>@endforeach
            <input type="hidden" name="status" :value="s">
            <div class="day-choices">
                @foreach (['worked' => 'check-circle-fill', 'idle' => 'pause-circle-fill', 'breakdown' => 'tools'] as $k => $icon)
                    @if ($k === 'worked' && $needs)<button type="button" class="day-{{ $k }}" :class="{ on: s === '{{ $k }}' }" @click="s = '{{ $k }}'"><x-icon :name="$icon" />{{ ContractOptions::statuses()[$k] }}</button>
                    @else<button type="submit" class="day-{{ $k }}" :class="{ on: s === '{{ $k }}' }" @click="s = '{{ $k }}'; $el.form.elements.status.value = '{{ $k }}'"><x-icon :name="$icon" />{{ ContractOptions::statuses()[$k] }}</button>@endif
                @endforeach
            </div>
            @if ($needs)
                <div class="mt-3" x-show="s === 'worked'" x-cloak>
                    @if ($needs === 'meter')
                        <div class="row g-2">
                            <div class="col-5"><label class="form-label" for="{{ $id }}s">{{ __('Morning reading') }}</label><input type="number" step="0.1" min="0" inputmode="decimal" name="meter_start" id="{{ $id }}s" value="{{ $val('meter_start', $log?->meter_start ?? $last) }}" class="form-control form-control-lg"></div>
                            <div class="col-7"><label class="form-label" for="{{ $id }}e">{{ __('Evening reading') }} ({{ $row->unitLabel() }})</label><input type="number" step="0.1" min="0" inputmode="decimal" name="meter_end" id="{{ $id }}e" value="{{ $val('meter_end', $log?->meter_end) }}" class="form-control form-control-lg fw-bold"></div>
                        </div>
                    @else
                        <label class="form-label" for="{{ $id }}q">{{ $row->rate_type === 'ton' ? __('How many tons?') : __('How many trips?') }}</label><input type="number" step="0.01" min="0" inputmode="decimal" name="quantity" id="{{ $id }}q" value="{{ $val('quantity', $log?->quantity) }}" class="form-control form-control-lg fw-bold">
                    @endif
                    @unless ($required)<div class="form-text">{{ __('You can leave it empty if you do not know.') }}</div>@endunless
                    <button class="btn btn-primary btn-lg w-100 mt-3"><x-icon name="check2-circle" />{{ __('Save') }}</button>
                </div>
            @endif
            <button type="button" class="btn btn-sm btn-link px-0 mt-2" @click="more = ! more"><x-icon name="camera" />{{ __('Add photo of signed sheet or a note (optional)') }}</button>
            <div x-show="more" x-cloak class="mt-2"><input type="file" name="photo" accept="image/*" capture="environment" class="form-control mb-2" aria-label="{{ __('Photo of log sheet') }}"><input name="remarks" maxlength="200" value="{{ $mine ? old('remarks') : $log?->remarks }}" class="form-control" placeholder="{{ __('Note (optional)') }}" aria-label="{{ __('Note (optional)') }}"></div>
        </div>
    </div>
</form>

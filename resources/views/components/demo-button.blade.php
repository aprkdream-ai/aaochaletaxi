@props(['role' => 'owner', 'size' => 'lg', 'variant' => 'primary', 'icon' => 'play-circle-fill'])
{{-- One click into the read-only live demo (POST, so crawlers and link prefetch never log in). Shows nothing while no demo is installed. --}}
@if (app(\App\Services\DemoDataService::class)->available())
<form method="POST" action="{{ route('demo.start', $role) }}" class="d-inline-flex" data-turbo="false">
    @csrf
    <button type="submit" {{ $attributes->class(["btn btn-$variant", "btn-$size" => $size]) }}><x-icon :name="$icon" />{{ $slot->isEmpty() ? __('Try live demo') : $slot }}</button>
</form>
@endif

@props(['name', 'alt' => '', 'eager' => false])
<div {{ $attributes->class('shot-frame') }}>
    <div class="shot-bar" aria-hidden="true"><span></span><span></span><span></span><i>aaochaletaxi.com</i></div>
    <x-shot :name="$name" :alt="$alt" :eager="$eager" />
</div>

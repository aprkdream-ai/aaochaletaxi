<div class="{{ empty($topic['portrait']) ? '' : 'row g-4 flex-lg-row-reverse' }}">
    @if (! empty($topic['shot']))
        <div class="{{ empty($topic['portrait']) ? 'mb-4' : 'col-lg-5 text-center' }}">
            @if (empty($topic['portrait']))<x-browser-frame :name="$topic['shot']" :alt="$topic['title']" eager />@else<x-shot :name="$topic['shot']" :alt="$topic['title']" portrait eager class="phone-shot phone-shot-sm" />@endif
        </div>
    @endif
    <div class="{{ empty($topic['portrait']) ? '' : 'col-lg-7' }}">
        <ol class="step-list">@foreach ($topic['steps'] as [$head, $text])<li><b>{{ $head }}</b><span>{{ $text }}</span></li>@endforeach</ol>
        @if ($topic['tips'])
            <div class="tip-box"><b><x-icon name="lightbulb-fill" /> {{ __('Good to know') }}</b><ul class="mb-0">@foreach ($topic['tips'] as $tip)<li>{{ $tip }}</li>@endforeach</ul></div>
        @endif
    </div>
</div>

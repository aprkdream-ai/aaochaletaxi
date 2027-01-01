@if (session(\App\Http\Middleware\DemoReadOnly::SESSION_KEY))
    <div class="demo-bar" role="status">
        <span><x-icon name="eye-fill" /> {{ __('Live demo with sample data. Changes are not saved.') }}</span>
        <x-demo-button :role="auth()->user()->type === \App\Enums\UserType::Driver ? 'owner' : 'driver'" size="sm" variant="ink" icon="arrow-left-right">{{ auth()->user()->type === \App\Enums\UserType::Driver ? __('Open owner panel') : __('Open driver app') }}</x-demo-button>
        <form method="POST" action="{{ route('logout') }}" data-turbo="false">@csrf<input type="hidden" name="next" value="register"><button class="btn btn-sm btn-light">{{ __('Start free trial') }}</button></form>
    </div>
@endif

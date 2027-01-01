<section class="section">
    <div class="container">
        <div class="cta reveal">
            <div class="row align-items-center g-4 position-relative" style="z-index:1">
                <div class="col-lg-7">
                    <h2 class="display-6 fw-800 mb-2">{{ __('See it yourself in 2 minutes') }}</h2>
                    <p class="mb-0 fs-5">{{ __('Open the live demo. No sign-up, no phone number, no card.') }}</p>
                </div>
                <div class="col-lg-5 d-flex flex-wrap gap-2 justify-content-lg-end">
                    <x-demo-button variant="ink" />
                    <a href="{{ route('register.operator') }}" class="btn btn-light btn-lg">{{ __('Start free trial') }}</a>
                </div>
            </div>
        </div>
    </div>
</section>

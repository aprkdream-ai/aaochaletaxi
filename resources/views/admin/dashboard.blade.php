<x-layouts.panel :title="__('Dashboard')" panel="admin">
    <x-hero-banner
        :title="__('Good :part, :name', ['part' => now()->hour < 12 ? __('morning') : (now()->hour < 17 ? __('afternoon') : __('evening')), 'name' => \Illuminate\Support\Str::before(auth()->user()->name, ' ')])"
        :subtitle="__('Platform overview').' · '.now()->translatedFormat('l, d M Y')"
        :kpis="[
            ['label' => __('Active operators'), 'value' => $stats['operators_active'], 'icon' => 'buildings', 'href' => route('admin.tenants.index', ['status' => 'active'])],
            ['label' => __('Revenue this month'), 'value' => \App\Support\Money::format($stats['revenue_month'], 0), 'icon' => 'graph-up-arrow', 'href' => \App\Support\PanelLink::to('admin.finance.reports')],
            ['label' => __('Bookings this month'), 'value' => number_format($stats['bookings_month']), 'icon' => 'journal-text'],
            ['label' => __('Pending approval'), 'value' => $stats['operators_pending'], 'icon' => 'hourglass-split', 'href' => route('admin.tenants.index', ['status' => 'pending'])],
        ]">
        <a href="{{ route('admin.tenants.index', ['status' => 'pending']) }}" class="btn btn-primary"><x-icon name="patch-check" />{{ __('Review pending') }}</a>
        @if (auth()->user()->hasPermission('admin.settings.manage'))<a href="{{ route('admin.settings.edit') }}" class="btn btn-glass"><x-icon name="gear" />{{ __('Settings') }}</a>@endif
    </x-hero-banner>

    @php
        $run = \App\Support\WebScheduler::lastRun();
        $cronOk = \App\Support\WebScheduler::cronIsActive();
    @endphp
    @if (! $cronOk)
        <div class="alert {{ $run ? 'alert-warning' : 'alert-danger' }} d-flex flex-wrap align-items-center gap-2 rounded-4 small">
            <x-icon name="clock-history" class="icon-lg" />
            <div class="me-auto min-w-0">
                <span class="fw-bold">{{ __('Cron job not detected.') }}</span>
                {{ $run ? __('Background jobs are running in web-fallback mode (last run :t). Add the hPanel cron for reliable emails & expiry.', ['t' => \Illuminate\Support\Carbon::parse($run['at'])->diffForHumans()]) : __('Background jobs have not run yet.') }}
                <code class="d-block mt-1 text-break">* * * * * /usr/bin/php {{ str_contains(base_path(), '/releases/') ? dirname(base_path(), 2).'/current' : base_path() }}/artisan schedule:run</code>
            </div>
        </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3"><x-stat-card :label="__('Trial / Paid')" :value="$stats['trials'].' / '.$stats['paid']" icon="credit-card" color="info" :href="\App\Support\PanelLink::to('admin.subscriptions.index')" /></div>
        <div class="col-6 col-xl-3"><x-stat-card :label="__('Customers')" :value="$stats['customers']" icon="people" color="primary" :hint="trans_choice('{0} No new enquiries|{1} :n new enquiry|[2,*] :n new enquiries', $stats['enquiries'], ['n' => $stats['enquiries']])" /></div>
        <div class="col-6 col-xl-3"><x-stat-card :label="__('Expiring in 7 days')" :value="$stats['expiring']" icon="alarm" color="warning" :href="\App\Support\PanelLink::to('admin.subscriptions.index', ['expiring' => 1])" /></div>
        <div class="col-6 col-xl-3"><x-stat-card :label="__('Open tickets · KYC')" :value="$stats['tickets'].' · '.$stats['kyc_pending']" icon="life-preserver" color="danger" :href="\App\Support\PanelLink::to('admin.support.index')" /></div>
    </div>

    <div class="card panel-card mb-4">
        <div class="card-header"><span class="d-flex align-items-center gap-2"><x-icon name="bar-chart" class="text-warning" />{{ __('New operator sign-ups · last 30 days') }}</span></div>
        <div class="card-body"><x-bar-chart :series="$chart" :label="__('New operator sign-ups per day')" /></div>
    </div>

    <div class="row g-3 align-items-start">
        <div class="col-lg-6">
            <div class="card panel-card h-100">
                <div class="card-header"><span class="d-flex align-items-center gap-2"><x-icon name="hourglass-split" class="text-warning" />{{ __('Awaiting approval') }}</span><a href="{{ route('admin.tenants.index', ['status' => 'pending']) }}" class="small fw-semibold">{{ __('View all') }}</a></div>
                <div class="list-group list-group-flush list-modern">
                    @forelse ($pendingTenants as $t)
                        <a href="{{ route('admin.tenants.show', $t) }}" class="list-group-item list-group-item-action d-flex align-items-center gap-3">
                            <span class="avatar">{{ mb_strtoupper(mb_substr($t->name, 0, 2)) }}</span>
                            <div class="min-w-0 flex-grow-1"><div class="fw-semibold text-truncate">{{ $t->name }}</div><div class="small text-muted-2">{{ $t->city }} · {{ $t->created_at->diffForHumans() }}</div></div>
                            <x-icon name="chevron-right" class="text-muted-2" />
                        </a>
                    @empty
                        <x-empty-state icon="check2-circle" :title="__('All caught up')" :text="__('No operators are waiting for approval.')" />
                    @endforelse
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card panel-card h-100">
                <div class="card-header"><span class="d-flex align-items-center gap-2"><x-icon name="activity" class="text-info" />{{ __('Recent activity') }}</span></div>
                <div class="list-group list-group-flush list-modern">
                    @forelse ($recentActivity as $log)
                        <div class="list-group-item d-flex align-items-center gap-3">
                            <span class="stat-ico tone-{{ \App\Support\AuditPresenter::tone($log->event) }}" style="width:2.25rem;height:2.25rem"><x-icon :name="\App\Support\AuditPresenter::icon($log->event)" /></span>
                            <div class="min-w-0 flex-grow-1">
                                <div class="d-flex justify-content-between gap-2"><span class="fw-semibold small">{{ \App\Support\AuditPresenter::label($log->event) }}</span><span class="small text-muted-2 text-nowrap">{{ $log->created_at->diffForHumans() }}</span></div>
                                <div class="small text-muted-2 text-truncate">{{ $log->user?->name ?? __('System') }}@if ($log->tenant) · {{ $log->tenant->name }}@endif</div>
                            </div>
                        </div>
                    @empty
                        <x-empty-state icon="activity" :title="__('No activity yet')" />
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-layouts.panel>

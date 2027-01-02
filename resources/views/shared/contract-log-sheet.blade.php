@php
    // Goes to the company's office: always in English (the PDF font has no Hindi letters).
    $ui = app()->getLocale(); app()->setLocale('en');
    $status = ['worked' => 'Worked', 'idle' => 'Idle / standby', 'breakdown' => 'Breakdown'];
    $num = fn ($n) => $n === null ? '' : \App\Support\ContractOptions::num($n);
    $latin = fn ($t) => preg_match('/[^\x{0000}-\x{024F}\x{2000}-\x{206F}\x{20A0}-\x{20CF}]/u', (string) $t) ? '' : $t; // Hindi notes would print as boxes
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"><title>Log sheet</title>
    <style>
        * { box-sizing: border-box; } body { margin: 0; font-family: "DejaVu Sans", sans-serif; font-size: 9.5px; color: #1a2233; }
        table { width: 100%; border-collapse: collapse; } .page { page-break-after: always; } .page:last-child { page-break-after: auto; }
        h1 { font-size: 15px; margin: 0; letter-spacing: 1px; } .muted { color: #5b6476; } .b { font-weight: bold; } .r { text-align: right; } .c { text-align: center; }
        .head td { vertical-align: top; padding: 2px 0; } .bar { height: 3px; background: #ffb703; margin: 8px 0; }
        .log th, .log td { border: 1px solid #c9cfdb; padding: 3.4px 5px; } .log th { background: #f1f3f7; font-size: 8.5px; text-transform: uppercase; }
        .sign td { padding-top: 46px; width: 50%; } .line { border-top: 1px solid #1a2233; padding-top: 4px; display: inline-block; min-width: 200px; }
    </style>
</head>
<body>
@foreach ($vehicles as $v)
    @php
        $row = $v->row; $needs = $row->needs(); $unit = $row->unitLabel('en'); $logs = $v->logs->keyBy(fn ($l) => $l->log_date->toDateString());
        $drivers = $v->logs->map(fn ($l) => $l->driver?->name)->filter()->unique()->take(3)->join(', ');
    @endphp
    <div class="page">
        <table class="head"><tr>
            <td style="width:58%"><div class="b" style="font-size:13px">{{ $tenant->legal_name ?: $tenant->name }}</div><div class="muted">{{ collect([$tenant->address_line, $tenant->city, $tenant->state])->filter()->join(', ') }}</div><div class="muted">{{ $tenant->phone }}</div></td>
            <td class="r"><h1>VEHICLE LOG SHEET</h1><div>{{ $from->format('d M Y') }} to {{ $to->format('d M Y') }}</div></td>
        </tr></table>
        <div class="bar"></div>
        <table class="head"><tr>
            <td style="width:58%"><span class="muted">Company:</span> <span class="b">{{ $contract->company->name }}</span><br><span class="muted">Site:</span> {{ $contract->site ?: '-' }}<br><span class="muted">Work order:</span> {{ $contract->work_order_no ?: '-' }}</td>
            <td><span class="muted">Vehicle:</span> <span class="b">{{ $row->vehicle->displayRegistration() }}</span><br><span class="muted">Make / model:</span> {{ $row->vehicle->make }} {{ $row->vehicle->model }}<br><span class="muted">Driver / operator:</span> {{ $latin($drivers) ?: '-' }}</td>
        </tr></table>
        <table class="log" style="margin-top:8px">
            <thead><tr><th style="width:13%">Date</th><th style="width:16%">Status</th>
                @if ($needs === 'meter')<th class="r">Start ({{ $unit }})</th><th class="r">End ({{ $unit }})</th><th class="r">Total</th>@elseif ($needs === 'quantity')<th class="r">{{ ucfirst($unit) }}</th>@endif<th style="width:28%">Remarks</th></tr></thead>
            <tbody>
                @for ($d = \Illuminate\Support\Carbon::parse($v->from); $d->toDateString() <= $v->to; $d->addDay())
                    @php $l = $logs->get($d->toDateString()); @endphp
                    <tr><td>{{ $d->format('d M, D') }}</td><td>{{ $l ? $status[$l->status] : '' }}</td>
                        @if ($needs === 'meter')<td class="r">{{ $num($l?->meter_start) }}</td><td class="r">{{ $num($l?->meter_end) }}</td><td class="r b">{{ $l && $l->meter_end !== null ? $num($l->metered()) : '' }}</td>@elseif ($needs === 'quantity')<td class="r b">{{ $num($l?->quantity) }}</td>@endif
                        <td>{{ $latin($l?->remarks) }}</td></tr>
                @endfor
                <tr class="b"><td>Total</td><td colspan="{{ $needs === 'meter' ? 3 : 1 }}">Worked {{ $v->worked }} · Idle {{ $v->idle }} · Breakdown {{ $v->breakdown }}</td>@if ($needs)<td class="r">{{ $num($v->units) }}</td>@endif<td>{{ $needs ? $unit : '' }}</td></tr>
            </tbody>
        </table>
        <table class="sign"><tr><td><span class="line">For {{ $tenant->name }}</span></td><td class="r"><span class="line c">Checked by: {{ $contract->company->name }}<br><span class="muted">Name, sign and stamp</span></span></td></tr></table>
    </div>
@endforeach
</body>
</html>
@php app()->setLocale($ui); @endphp

@extends('layouts.app')
@section('title', $shipment->shipment_number)

@section('content')
<div class="mb-4 flex flex-wrap items-center gap-3">
    <h1 class="text-2xl font-extrabold tracking-tight text-matcha-900">{{ $shipment->shipment_number }}</h1>
    @include('partials.badge', ['class' => $shipment->current_status->badgeClass(), 'text' => $shipment->current_status->value])
    @include('partials.delay', ['shipment' => $shipment])
    <div class="ml-auto flex gap-2">
        @can('approve', $shipment)
            @writable
            @if($shipment->expected_departure_at && $shipment->expected_arrival_at)
                <form method="POST" action="{{ route('shipments.approve', $shipment) }}">
                    @csrf
                    <button class="btn-accent" type="submit">Approve and process</button>
                </form>
            @else
                {{-- The schedule is set by whoever processes the request: go to the edit form first. --}}
                <a class="btn-accent" href="{{ route('shipments.edit', $shipment) }}">Approve and process</a>
            @endif
            @endwritable
        @endcan
        @can('update', $shipment)
            <a class="btn-light" href="{{ route('shipments.edit', $shipment) }}">Edit</a>
        @endcan
        @can('delete', $shipment)
            @if(in_array($shipment->current_status->value, ['PENDING', 'CREATED'], true))
                <form method="POST" action="{{ route('shipments.destroy', $shipment) }}" onsubmit="return confirm('Delete this shipment?');">
                    @csrf @method('DELETE')
                    <button class="btn-danger" type="submit">Delete</button>
                </form>
            @endif
        @endcan
        <a class="btn-light" href="{{ route('shipments.index') }}">Back</a>
    </div>
</div>

@if($shipment->current_status->value === 'PENDING')
    <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">
        @if(auth()->user()->isStaff())
            This shipment request is waiting for confirmation. Set the departure and arrival dates, complete the data if needed, then approve it.
        @else
            Your shipment request is waiting for confirmation from an admin or operator.
        @endif
    </div>
@endif

@php
    // Tahap tampilan: 0 Created, 1 Booked, 2 Picked, 3 Transit, 4 Delivered (ARRIVED = Transit selesai, menunggu Delivered).
    $stageIndex = match ($shipment->current_status->value) {
        'CREATED' => 0, 'BOOKED' => 1, 'PICKED_UP' => 2, 'IN_TRANSIT', 'ARRIVED' => 3, 'DELIVERED' => 4, default => -1,
    };
    $cancelled = $shipment->current_status->value === 'CANCELLED';
    $firstAt = fn (string $st) => optional($events->first(fn ($e) => $e->status?->value === $st))->occurred_at;
    $steps = [
        ['label' => 'Created',  'at' => $shipment->created_at],
        ['label' => 'Booked',   'at' => $firstAt('BOOKED')],
        ['label' => 'Picked',   'at' => $firstAt('PICKED_UP')],
        ['label' => 'Transit',  'at' => $firstAt('IN_TRANSIT')],
        ['label' => 'Delivered', 'at' => $firstAt('DELIVERED')],
    ];
@endphp
<style>
    .ct-steps{display:flex;align-items:flex-start;margin:6px 0 2px}
    .ct-step{flex:1;position:relative;text-align:center;min-width:0}
    .ct-step::before{content:"";position:absolute;top:17px;left:-50%;width:100%;height:3px;background:#e5e7e1;z-index:0}
    .ct-step:first-child::before{display:none}
    .ct-step.is-done::before,.ct-step.is-current::before{background:#506E33}
    .ct-dot{position:relative;z-index:1;width:36px;height:36px;margin:0 auto;border-radius:50%;display:flex;align-items:center;justify-content:center;background:#fff;border:3px solid #e5e7e1;color:#fff}
    .ct-step.is-done .ct-dot{background:#506E33;border-color:#506E33}
    .ct-step.is-current .ct-dot{border-color:#e67b9c;box-shadow:0 0 0 5px rgba(230,123,156,.22);animation:ctPulse 1.8s ease-in-out infinite}
    .ct-dot svg{width:18px;height:18px}
    .ct-name{margin-top:8px;font-size:.8rem;font-weight:600;color:#6b7280}
    .ct-step.is-done .ct-name,.ct-step.is-current .ct-name{color:#26331A}
    .ct-time{margin-top:2px;font-size:.68rem;line-height:1.25;color:#9ca3af}
    @keyframes ctPulse{50%{box-shadow:0 0 0 9px rgba(230,123,156,.08)}}
    @media (max-width:520px){.ct-name{font-size:.68rem}.ct-time{display:none}.ct-dot{width:30px;height:30px}.ct-step::before{top:14px}}
</style>
<div class="card mb-4">
    <h2 class="mb-3 font-semibold">Shipment status</h2>
    @if($cancelled)
        <p class="rounded-lg bg-red-50 p-3 text-sm text-red-700">Shipment cancelled.</p>
    @else
        <div class="ct-steps" id="ct-steps">
            @foreach($steps as $i => $st)
                @php $state = $i <= $stageIndex ? 'is-done' : ($i === $stageIndex + 1 ? 'is-current' : ''); @endphp
                <div class="ct-step {{ $state }}">
                    <div class="ct-dot">
                        @if($state === 'is-done')
                            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M4 10.5l4 4 8-9"/></svg>
                        @endif
                    </div>
                    <div class="ct-name">{{ $st['label'] }}</div>
                    @if($state === 'is-done' && $st['at'])
                        <div class="ct-time">{{ $st['at']->format('d M H:i') }} UTC</div>
                    @endif
                </div>
            @endforeach
        </div>
        <p class="mt-4 text-center text-xs text-ink-500">
            @if($shipment->current_status->value === 'DELIVERED')
                <span>Delivered</span> {{ $shipment->actual_arrival_at?->format('Y-m-d H:i') }} UTC
            @elseif($shipment->current_status->value === 'PENDING')
                <span>Waiting for confirmation from an admin or operator.</span>
            @else
                <span>ETA</span> {{ ($shipment->estimated_arrival_at ?? $shipment->expected_arrival_at)?->format('Y-m-d H:i') ?? '-' }} UTC
                @if($shipment->current_location_label) &middot; {{ $shipment->current_location_label }} @endif
                &middot; <span>Updated automatically</span>
            @endif
        </p>
    @endif
</div>

<div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
    <div class="card lg:col-span-2">
        <h2 class="mb-3 font-semibold">Details</h2>
        <div class="mb-4 rounded-xl border border-ink-100 bg-ink-50 p-3">
            <p class="label">Goods information</p>
            @forelse($shipment->items as $item)
                <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-0.5 border-b border-ink-100 py-1.5 text-sm last:border-0">
                    <span class="font-semibold">{{ $item->description }}</span>
                    <span class="text-ink-600">{{ $item->quantity }} &times;@if($item->weight_kg) &middot; {{ rtrim(rtrim(number_format($item->weight_kg, 2, '.', ''), '0'), '.') }} kg @endif @if($item->volume_cbm) &middot; {{ rtrim(rtrim(number_format($item->volume_cbm, 2, '.', ''), '0'), '.') }} m³ @endif</span>
                </div>
            @empty
                <p class="text-sm text-ink-500">No item name has been entered for this shipment.@can('update', $shipment)@writable <a class="font-semibold underline" href="{{ route('shipments.edit', $shipment) }}">Add it</a>@endwritable @endcan</p>
            @endforelse
            <p class="mt-2 text-xs text-ink-500">{{ config('cargotrace.cargo_types.'.$shipment->cargo_type, $shipment->cargo_type) }} &middot; {{ number_format($shipment->weight_kg, 2) }} kg @if($shipment->volume_cbm !== null) &middot; {{ number_format($shipment->volume_cbm, 2) }} m³ @endif</p>
        </div>
        <dl class="grid grid-cols-2 gap-x-4 gap-y-3 text-sm md:grid-cols-3">
            <div><dt class="label">Customer</dt><dd>{{ $shipment->customer->name }}</dd></div>
            <div><dt class="label">Carrier</dt><dd>{{ $shipment->carrier->name }}</dd></div>
            <div><dt class="label">Reference</dt><dd>{{ $shipment->reference_number ?? '-' }}</dd></div>
            <div><dt class="label">Origin</dt><dd>{{ $shipment->origin->name }}</dd></div>
            <div><dt class="label">Destination</dt><dd>{{ $shipment->destination->name }}</dd></div>
            <div><dt class="label">Cargo</dt><dd>{{ config('cargotrace.cargo_types.'.$shipment->cargo_type, $shipment->cargo_type) }}</dd></div>
            <div><dt class="label">Weight</dt><dd>{{ number_format($shipment->weight_kg, 2) }} kg</dd></div>
            <div><dt class="label">Volume</dt><dd>{{ $shipment->volume_cbm !== null ? number_format($shipment->volume_cbm, 2).' m³' : '-' }}</dd></div>
            <div><dt class="label">Created by</dt><dd>{{ $shipment->creator->name }}</dd></div>
            <div><dt class="label">Expected departure</dt><dd>{{ $shipment->expected_departure_at ? $shipment->expected_departure_at->format('Y-m-d H:i').' UTC' : '-' }}</dd></div>
            <div><dt class="label">Expected arrival</dt><dd>{{ $shipment->expected_arrival_at ? $shipment->expected_arrival_at->format('Y-m-d H:i').' UTC' : '-' }}</dd></div>
            <div><dt class="label">ETA</dt><dd>{{ $shipment->estimated_arrival_at ? $shipment->estimated_arrival_at->format('Y-m-d H:i').' UTC' : '-' }}</dd></div>
            <div><dt class="label">Actual arrival</dt><dd>{{ $shipment->actual_arrival_at?->format('Y-m-d H:i') ?? '-' }}</dd></div>
            <div class="col-span-2"><dt class="label">Current location</dt>
                <dd>{{ $shipment->current_location_label ?? 'Unknown' }}
                    @if($shipment->last_event_at)<span class="text-xs text-ink-500">(as of {{ $shipment->last_event_at->format('Y-m-d H:i') }} UTC)</span>@endif</dd></div>
        </dl>
        <div class="mt-4 rounded-lg bg-ink-50 p-3 text-sm">
            <p class="label">ETA / delay rule result</p>
            <p>{{ $delay['reason'] }}</p>
        </div>
    </div>

    <div class="card">
        <h2 class="mb-1 font-semibold">Weather at current position</h2>
        <p class="mb-3 text-xs text-ink-500">External API (Open-Meteo). Informational only &mdash; not a delay prediction.</p>
        <div id="weather" class="text-sm text-ink-600">Loading&hellip;</div>
    </div>
</div>

@include('shipments._delivery', ['shipment' => $shipment])

<div class="card mt-4">
    <h2 class="mb-2 font-semibold">Route map</h2>
    <div id="map" class="h-96 w-full rounded-lg"></div>
    <p class="mt-2 text-xs text-ink-500">
        <span class="text-matcha-600">&#9679;</span> origin &nbsp;
        <span class="text-red-600">&#9679;</span> destination &nbsp;
        <span class="text-matcha-600">&#9679;</span> tracking points &nbsp;
        <span class="text-red-700">&#9679;</span> exception
    </p>
</div>

<div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
    <div class="card">
        <h2 class="mb-3 font-semibold">Tracking timeline</h2>
        <ol class="relative ml-3 border-l border-ink-200">
            @forelse($events as $e)
                <li class="mb-5 ml-4">
                    <span class="absolute -left-1.5 mt-1.5 h-3 w-3 rounded-full {{ $e->is_exception ? 'bg-red-600' : 'bg-matcha-600' }}"></span>
                    <p class="text-sm font-semibold {{ $e->is_exception ? 'text-red-700' : '' }}">
                        {{ $e->is_exception ? 'EXCEPTION' : ($e->status?->value ?? str_replace('_', ' ', $e->event_type)) }}
                    </p>
                    <p class="text-xs text-ink-500">{{ $e->occurred_at->format('Y-m-d H:i') }} UTC
                        @if($e->location_label) &middot; {{ $e->location_label }}@endif
                        @if($e->creator) &middot; {{ $e->creator->name }}@endif</p>
                    @if($e->description)<p class="mt-1 text-sm text-ink-700">{{ $e->description }}</p>@endif
                </li>
            @empty
                <li class="ml-4 text-sm text-ink-500">No events yet.</li>
            @endforelse
        </ol>
    </div>

    <div class="space-y-4">
        <div class="card">
            <h2 class="mb-3 font-semibold">Exceptions</h2>
            @forelse($exceptions as $x)
                <div class="mb-3 rounded-lg border border-ink-200 p-3 text-sm">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-semibold">{{ $x->type->value }}</span>
                        @include('partials.badge', ['class' => $x->severity->badgeClass(), 'text' => $x->severity->value])
                        @include('partials.badge', ['class' => $x->status->badgeClass(), 'text' => $x->status->value])
                    </div>
                    <p class="mt-1">{{ $x->description }}</p>
                    <p class="mt-1 text-xs text-ink-500">Detected {{ $x->detected_at->format('Y-m-d H:i') }} UTC
                        @if($x->resolved_at) &middot; Resolved {{ $x->resolved_at->format('Y-m-d H:i') }} UTC @endif</p>
                    @if($x->resolution_notes)<p class="mt-1 text-xs">Notes: {{ $x->resolution_notes }}</p>@endif

                    @can('manageExceptions', $shipment)
                        @if($x->status->allowedNext())
                            <form method="POST" action="{{ route('exceptions.update', $x) }}" class="mt-2 flex flex-wrap gap-2">
                                @csrf @method('PATCH')
                                <select class="input w-auto" name="status">
                                    @foreach($x->status->allowedNext() as $n)
                                        <option value="{{ $n->value }}">{{ $n->value }}</option>
                                    @endforeach
                                </select>
                                <input class="input flex-1" type="text" name="resolution_notes" placeholder="Notes (optional)">
                                <button class="btn" type="submit">Update</button>
                            </form>
                        @endif
                    @endcan
                </div>
            @empty
                <p class="text-sm text-ink-500">No exceptions.</p>
            @endforelse

            @can('manageExceptions', $shipment)
                @if($shipment->current_status->value !== 'CANCELLED')
                    <form method="POST" action="{{ route('shipments.exceptions.store', $shipment) }}" class="mt-4 space-y-2 border-t pt-4">
                        @csrf
                        <p class="text-sm font-semibold">Open an exception</p>
                        <div class="grid grid-cols-2 gap-2">
                            <select class="input" name="type" required>
                                @foreach(\App\Enums\ExceptionType::cases() as $t)<option value="{{ $t->value }}">{{ $t->value }}</option>@endforeach
                            </select>
                            <select class="input" name="severity" required>
                                @foreach(\App\Enums\Severity::cases() as $sv)<option value="{{ $sv->value }}">{{ $sv->value }}</option>@endforeach
                            </select>
                        </div>
                        <textarea class="input" name="description" rows="2" required placeholder="What happened?"></textarea>
                        <button class="btn" type="submit">Open exception</button>
                    </form>
                @endif
            @endcan
        </div>

        @can('addTracking', $shipment)
            @if(! $shipment->current_status->isTerminal())
                <div class="card">
                    <h2 class="mb-3 font-semibold">Add tracking event</h2>
                    <form method="POST" action="{{ route('shipments.tracking.store', $shipment) }}" class="space-y-3" id="tracking-form">
                        @csrf
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="label">Event type</label>
                                <select class="input" name="event_type" id="event_type">
                                    <option value="STATUS_UPDATE">Status update</option>
                                    <option value="CHECKPOINT">Position checkpoint</option>
                                    <option value="ETA_UPDATE">ETA update</option>
                                </select>
                            </div>
                            <div id="status-box">
                                <label class="label">New status</label>
                                <select class="input" name="status">
                                    @foreach([\App\Enums\ShipmentStatus::BOOKED, \App\Enums\ShipmentStatus::PICKED_UP, \App\Enums\ShipmentStatus::IN_TRANSIT, \App\Enums\ShipmentStatus::ARRIVED, \App\Enums\ShipmentStatus::DELIVERED, \App\Enums\ShipmentStatus::CANCELLED] as $n)
                                        {{-- Semua tahap ditampilkan; yang belum boleh (urutan status divalidasi backend) dinonaktifkan. --}}
                                        <option value="{{ $n->value }}" @disabled(! $shipment->current_status->canTransitionTo($n) || ($n->value === 'DELIVERED' && ! auth()->user()->isAdmin()))>{{ $n->value }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div id="eta-box" class="hidden">
                                <label class="label">New ETA (UTC)</label>
                                <input class="input" type="datetime-local" name="estimated_arrival_at">
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="label">Known location</label>
                                <select class="input" name="location_id" data-searchable>
                                    <option value="">None</option>
                                    @foreach($locations as $l)<option value="{{ $l->id }}">{{ $l->name }}</option>@endforeach
                                </select>
                            </div>
                            <div>
                                <label class="label">Location label</label>
                                <input class="input" type="text" name="location_label" maxlength="255">
                            </div>
                            <div>
                                <label class="label">Latitude</label>
                                <input class="input" type="number" step="any" name="latitude" min="-90" max="90">
                            </div>
                            <div>
                                <label class="label">Longitude</label>
                                <input class="input" type="number" step="any" name="longitude" min="-180" max="180">
                            </div>
                        </div>
                        <div>
                            <label class="label">Occurred at (UTC, empty = now)</label>
                            <input class="input" type="datetime-local" name="occurred_at">
                        </div>
                        <textarea class="input" name="description" rows="2" placeholder="Description"></textarea>
                        <button class="btn" type="submit">Add event</button>
                    </form>
                </div>
            @endif
        @endcan
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="{{ asset('js/ct-map.js') }}?v={{ filemtime(public_path('js/ct-map.js')) }}"></script>
<script src="{{ asset('js/ct-live.js') }}?v={{ filemtime(public_path('js/ct-live.js')) }}"></script>
<script>
(function () {
    const data = @json($mapData);
    const map = CT.baseMap('map', [15, 80], 3);

    function popup(lines) {
        const box = document.createElement('div');
        lines.filter(Boolean).forEach((t, i) => {
            const d = document.createElement('div'); d.textContent = CT.tx(t);
            if (i === 0) { d.style.fontWeight = '600'; }
            box.appendChild(d);
        });
        return box;
    }

    const bounds = [];
    const path = [[data.origin.lat, data.origin.lng]];

    const originMk = L.circleMarker([data.origin.lat, data.origin.lng], { radius: 9, color: '#26331A', fillColor: '#506E33', fillOpacity: 1 })
        .bindPopup(popup(['Origin', data.origin.name])).addTo(map);
    CT.label(originMk, data.origin.name, -10);   // nama asal
    bounds.push([data.origin.lat, data.origin.lng]);

    data.points.forEach((p) => {
        L.circleMarker([p.lat, p.lng], {
            radius: 6, color: p.exception ? '#9E3256' : '#3F5729',
            fillColor: p.exception ? '#E67B9C' : '#86A85D', fillOpacity: 0.9
        }).bindPopup(popup([p.exception ? 'EXCEPTION' : (p.status || p.type), p.time, p.label])).addTo(map);
        if (!p.exception) { path.push([p.lat, p.lng]); }
        bounds.push([p.lat, p.lng]);
    });

    const destMk = CT.pin([data.destination.lat, data.destination.lng]).bindPopup(popup(['Destination', data.destination.name])).addTo(map);
    CT.label(destMk, data.destination.name, -38);   // nama tujuan
    bounds.push([data.destination.lat, data.destination.lng]);

    const here = path[path.length - 1], dest = [data.destination.lat, data.destination.lng];
    const routes = L.layerGroup().addTo(map);
    // Real-road route (ROAD), great-circle (SEA/AIR), travelled trail, and a vehicle that keeps moving toward the ETA.
    CT.liveRoute(map, routes, { from: path[0], here: (data.done || data.arrived) ? dest : here, dest: dest, mode: data.mode, delayed: data.delayed, done: data.done, arrived: data.arrived,
        lastAt: data.last_ts, eta: data.eta_ts, dep: data.dep_ts, arr: data.arr_ts, popup: popup([data.number, CT.modeLabel(data.mode)]), fit: false });
    map.fitBounds(bounds, { padding: [40, 40] });

    // Live updates: when an operator (or the demo simulator) records a new event, reload so status, timeline and map are current.
    if (!data.done) {
        let seen = null;
        const probe = () => fetch('{{ route('shipments.live', $shipment) }}', { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then((r) => (r.ok ? r.json() : null))
            .then((d) => {
                if (!d) { return; }
                const key = d.status;   // muat ulang hanya saat status berubah (titik posisi baru tidak perlu reload)
                const typing = document.activeElement && /INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName);
                if (seen !== null && key !== seen && !typing) { window.location.reload(); }
                seen = key;
            }).catch(() => {});
        probe(); setInterval(probe, 15000);
    }

    // Weather (external API; failures are shown, never thrown)
    const w = document.getElementById('weather');
    fetch('{{ route('shipments.weather', $shipment) }}', { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
        .then((r) => { if (!r.ok) { throw new Error('HTTP ' + r.status); } return r.json(); })
        .then((d) => {
            w.textContent = '';
            const add = (t, bold) => { const p = document.createElement('p'); p.textContent = t; if (bold) { p.className = 'font-semibold text-ink-800'; } w.appendChild(p); };
            add(d.location.label, true);
            if (!d.available) { add('Weather unavailable: ' + d.message); return; }
            add(d.condition + ', ' + d.temperature_c + ' °C');
            add('Wind ' + d.wind_kmh + ' km/h · Precipitation ' + d.precipitation_mm + ' mm');
            add('Observed ' + d.observed_at + ' UTC · ' + d.source);
        })
        .catch(() => { w.textContent = 'Weather could not be loaded right now.'; });

    // Toggle tracking form fields by event type
    const type = document.getElementById('event_type');
    if (type) {
        const sync = () => {
            document.getElementById('status-box').classList.toggle('hidden', type.value !== 'STATUS_UPDATE');
            document.getElementById('eta-box').classList.toggle('hidden', type.value !== 'ETA_UPDATE');
        };
        type.addEventListener('change', sync); sync();
    }
})();
</script>
@endpush
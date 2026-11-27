@php
    // Inline SVG line chart (no chart library). viewBox 480x220.
    $max = max(1, collect($series)->max('count'));
    $n = count($series);
    $x = fn ($i) => 30 + ($n > 1 ? $i * (430 / ($n - 1)) : 0);
    $y = fn ($c) => 190 - ($c / $max) * 160;
    $points = collect($series)->map(fn ($p, $i) => round($x($i), 1).','.round($y($p['count']), 1))->implode(' ');
    $step = $days === 7 ? 1 : 5;
@endphp
<x-layouts.manage title="Overview">
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-2xl border border-stone-200 bg-white p-4"><p class="text-xs text-muted">Total feedback</p><p class="text-3xl font-semibold text-forest">{{ $total }}</p></div>
        <div class="rounded-2xl border border-stone-200 bg-white p-4"><p class="text-xs text-muted">Last 30 days</p><p class="text-3xl font-semibold text-forest">{{ $last30 }}</p>
            @if ($trend !== null)<p class="text-xs {{ $trend >= 0 ? 'text-emerald-700' : 'text-red-700' }}">{{ $trend >= 0 ? '+' : '' }}{{ $trend }}% vs previous 30 days</p>@endif</div>
        <div class="rounded-2xl border border-stone-200 bg-white p-4"><p class="text-xs text-muted">Average overall rating</p><p class="text-3xl font-semibold text-forest">{{ $average ?? '—' }}<span class="text-base text-muted"> / 5</span></p></div>
        <a href="{{ route('manage.feedback', ['rating' => 1]) }}" class="rounded-2xl border border-stone-200 bg-white p-4"><p class="text-xs text-muted">Needs attention (30 days)</p><p class="text-3xl font-semibold {{ $attention ? 'text-red-700' : 'text-forest' }}">{{ $attention }}</p></a>
    </div>

    <div class="mt-4 rounded-2xl border border-stone-200 bg-white p-4">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-forest">Feedback per day</h2>
            <div class="flex gap-1 text-xs">
                @foreach ([7, 30] as $r)<a href="{{ route('manage.dashboard', ['range' => $r]) }}" class="rounded-full border px-3 py-1 {{ $days === $r ? 'border-forest bg-forest text-white' : 'border-stone-300' }}">{{ $r }} days</a>@endforeach
            </div>
        </div>
        <svg viewBox="0 0 480 220" class="mt-2 w-full" role="img" aria-label="Feedback submissions per day for the last {{ $days }} days">
            @foreach ([0, 0.5, 1] as $g)
                <line x1="30" x2="460" y1="{{ 190 - $g * 160 }}" y2="{{ 190 - $g * 160 }}" stroke="#e7e5df" />
                <text x="24" y="{{ 194 - $g * 160 }}" text-anchor="end" font-size="10" fill="#6b736d">{{ round($max * $g) }}</text>
            @endforeach
            <polyline points="{{ $points }}" fill="none" stroke="#173f35" stroke-width="2" stroke-linejoin="round" />
            @foreach ($series as $i => $p)
                <circle cx="{{ round($x($i), 1) }}" cy="{{ round($y($p['count']), 1) }}" r="4" fill="#c5a56a"><title>{{ $p['label'] }}: {{ $p['count'] }}</title></circle>
                @if ($i % $step === 0 || $i === $n - 1)
                    <text x="{{ round($x($i), 1) }}" y="210" text-anchor="middle" font-size="9" fill="#6b736d">{{ $p['label'] }}</text>
                @endif
            @endforeach
        </svg>
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        <div class="rounded-2xl border border-stone-200 bg-white p-4 lg:col-span-2">
            <div class="flex items-center justify-between"><h2 class="font-semibold text-forest">Recent feedback</h2><a class="text-sm text-forest underline" href="{{ route('manage.feedback') }}">View all</a></div>
            <ul class="mt-2 divide-y divide-stone-100">
                @forelse ($recent as $f)
                    <li><a href="{{ route('manage.feedback.show', $f) }}" class="flex items-center justify-between gap-3 py-3 text-sm">
                        <span><span class="font-semibold">{{ $f->reference }}</span> · Table {{ $f->table?->number ?? '—' }}<br><span class="text-muted">{{ \App\Models\FeedbackSubmission::TYPES[$f->type] ?? $f->type }} · {{ $f->created_at->diffForHumans() }}</span></span>
                        <span class="whitespace-nowrap text-gold-600">{{ $f->overall_satisfaction }} ★</span></a></li>
                @empty<li class="py-6 text-center text-sm text-muted">No feedback yet.</li>
                @endforelse
            </ul>
        </div>
        <a href="{{ route('manage.assistance') }}" class="rounded-2xl border border-stone-200 bg-white p-4"><p class="text-xs text-muted">Open assistance requests</p><p class="text-3xl font-semibold {{ $openAssistance ? 'text-red-700' : 'text-forest' }}">{{ $openAssistance }}</p></a>
    </div>
</x-layouts.manage>

@php use App\Models\FeedbackSubmission as F; @endphp
<x-layouts.manage :title="'Feedback '.$item->reference">
    <a href="{{ route('manage.feedback') }}" class="text-sm text-forest underline">← All feedback</a>
    <div class="mt-3 grid gap-4 lg:grid-cols-3">
        <div class="space-y-4 lg:col-span-2">
            <div class="rounded-2xl border border-stone-200 bg-white p-4">
                <p class="text-sm text-muted">Table {{ $item->table?->number ?? '—' }} · {{ F::TYPES[$item->type] ?? $item->type }}@if ($item->category) · {{ F::CATEGORIES[$item->category] ?? $item->category }}@endif · {{ $item->created_at->format('d M Y H:i') }} · {{ strtoupper($item->locale ?? 'en') }}</p>
                @if ($item->comments)<p class="mt-3 whitespace-pre-line">{{ $item->comments }}</p>@else<p class="mt-3 text-muted">No written message.</p>@endif
            </div>
            <div class="rounded-2xl border border-stone-200 bg-white p-4">
                <h2 class="mb-2 font-semibold text-forest">Ratings</h2>
                @foreach (F::RATINGS as $key => $r)
                    <div class="border-b border-stone-100 py-2 text-sm last:border-0">
                        <div class="flex justify-between"><span>{{ $r['title'] }}</span><span class="text-gold-600">{{ $item->$key }} ★</span></div>
                        @if (! empty($item->followups[$key]))<p class="mt-1 text-muted">“{{ $item->followups[$key] }}”</p>@endif
                    </div>
                @endforeach
            </div>
            @if ($item->photo_path)<div class="rounded-2xl border border-stone-200 bg-white p-4"><h2 class="mb-2 font-semibold text-forest">Photo</h2><img src="{{ route('manage.feedback.photo', $item) }}" alt="Guest photo" class="max-h-96 rounded-lg"></div>@endif
        </div>
        <div class="space-y-4">
            @can('manage')
                <div class="rounded-2xl border border-stone-200 bg-white p-4">
                    <h2 class="mb-2 font-semibold text-forest">Status</h2>
                    <form method="POST" action="{{ route('manage.feedback.status', $item) }}" class="flex gap-2" data-once>@csrf @method('PATCH')
                        <select name="status" class="min-w-0 flex-1 rounded-xl border border-stone-300 px-3 py-2">@foreach (F::STATUSES as $v => $l)<option value="{{ $v }}" @selected($item->status === $v)>{{ $l }}</option>@endforeach</select>
                        <button class="rounded-xl bg-forest px-4 text-white">Save</button></form>
                </div>
                <div class="rounded-2xl border border-stone-200 bg-white p-4 text-sm">
                    <h2 class="mb-2 font-semibold text-forest">Guest contact</h2>
                    <p>{{ $item->guest_name ?: 'Anonymous' }}</p><p class="text-muted">{{ $item->guest_contact ?: 'No contact given' }}</p>
                </div>
            @else
                <div class="rounded-2xl border border-stone-200 bg-white p-4 text-sm"><h2 class="font-semibold text-forest">Status</h2><p>{{ F::STATUSES[$item->status] ?? $item->status }}</p></div>
            @endcan
        </div>
    </div>
</x-layouts.manage>

@php use App\Models\AssistanceRequest as A; @endphp
<x-layouts.manage title="Assistance requests">
    <div class="mb-4 flex flex-wrap gap-2 text-sm">
        <a href="{{ route('manage.assistance') }}" class="rounded-full border px-3 py-1 {{ request('status') ? 'border-stone-300' : 'border-forest bg-forest text-white' }}">All</a>
        @foreach (A::STATUSES as $v => $l)<a href="{{ route('manage.assistance', ['status' => $v]) }}" class="rounded-full border px-3 py-1 {{ request('status') === $v ? 'border-forest bg-forest text-white' : 'border-stone-300' }}">{{ $l }}</a>@endforeach
    </div>
    <div class="space-y-3">
        @forelse ($items as $a)
            <div class="rounded-2xl border border-stone-200 bg-white p-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div><p class="font-semibold text-forest">Table {{ $a->table?->number ?? '—' }} · {{ A::TYPES[$a->type]['title'] ?? $a->type }}</p>
                        <p class="text-xs text-muted">{{ $a->reference }} · {{ $a->created_at->diffForHumans() }}</p>
                        @if ($a->message)<p class="mt-2 text-sm">{{ $a->message }}</p>@endif</div>
                    <form method="POST" action="{{ route('manage.assistance.status', $a) }}" class="flex gap-1" data-once>@csrf @method('PATCH')
                        <select name="status" class="rounded-xl border border-stone-300 px-2 py-2 text-sm">@foreach (A::STATUSES as $v => $l)<option value="{{ $v }}" @selected($a->status === $v)>{{ $l }}</option>@endforeach</select>
                        <button class="rounded-xl bg-forest px-3 text-sm text-white">Update</button></form>
                </div>
            </div>
        @empty<p class="rounded-2xl border border-stone-200 bg-white p-8 text-center text-muted">No requests.</p>@endforelse
    </div>
    <div class="mt-4">{{ $items->links() }}</div>
</x-layouts.manage>

@php use App\Models\FeedbackSubmission as F; @endphp
<x-layouts.manage title="Feedback">
    <form method="GET" class="mb-4 grid grid-cols-2 gap-2 lg:grid-cols-5">
        <input name="q" value="{{ request('q') }}" placeholder="Reference or text" class="col-span-2 rounded-xl border border-stone-300 bg-white px-3 py-2">
        <select name="type" class="rounded-xl border border-stone-300 bg-white px-3 py-2"><option value="">All types</option>@foreach (F::TYPES as $v => $l)<option value="{{ $v }}" @selected(request('type') === $v)>{{ $l }}</option>@endforeach</select>
        <select name="status" class="rounded-xl border border-stone-300 bg-white px-3 py-2"><option value="">All statuses</option>@foreach (F::STATUSES as $v => $l)<option value="{{ $v }}" @selected(request('status') === $v)>{{ $l }}</option>@endforeach</select>
        <select name="rating" class="rounded-xl border border-stone-300 bg-white px-3 py-2"><option value="">Any rating</option>@foreach ([1,2,3,4,5] as $n)<option value="{{ $n }}" @selected((int) request('rating') === $n)>{{ $n }} ★</option>@endforeach</select>
        <button class="col-span-2 rounded-xl bg-forest py-2 text-white lg:col-span-5">Filter</button>
    </form>
    <div class="overflow-x-auto rounded-2xl border border-stone-200 bg-white">
        <table class="w-full min-w-[34rem] text-left text-sm">
            <thead class="bg-stone-50 text-xs text-muted"><tr><th class="p-3">Reference</th><th class="p-3">Table</th><th class="p-3">Type</th><th class="p-3">Overall</th><th class="p-3">Status</th><th class="p-3">Date</th></tr></thead>
            <tbody class="divide-y divide-stone-100">
            @forelse ($items as $f)
                <tr><td class="p-3"><a class="font-semibold text-forest underline" href="{{ route('manage.feedback.show', $f) }}">{{ $f->reference }}</a></td>
                    <td class="p-3">{{ $f->table?->number ?? '—' }}</td><td class="p-3">{{ F::TYPES[$f->type] ?? $f->type }}</td>
                    <td class="p-3 text-gold-600">{{ $f->overall_satisfaction }} ★</td><td class="p-3">{{ F::STATUSES[$f->status] ?? $f->status }}</td>
                    <td class="p-3 text-muted">{{ $f->created_at->format('d M Y H:i') }}</td></tr>
            @empty<tr><td colspan="6" class="p-8 text-center text-muted">No feedback found.</td></tr>@endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $items->links() }}</div>
</x-layouts.manage>

<x-layouts.manage title="Settings">
    @if ($errors->any())<div class="mb-4 rounded-lg border border-red-300 bg-red-50 p-3 text-sm text-red-800" role="alert">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif
    <form method="POST" action="{{ route('manage.settings.save') }}" class="max-w-xl space-y-3 rounded-2xl border border-stone-200 bg-white p-5" data-once>
        @csrf @method('PUT')
        <label class="block text-sm font-semibold" for="manager_phone">Manager phone number (shown to guests)</label>
        <input id="manager_phone" name="manager_phone" value="{{ old('manager_phone', $settings->manager_phone) }}" placeholder="+250 7XX XXX XXX" class="w-full rounded-xl border border-stone-300 px-3 py-2">
        <label class="block text-sm font-semibold" for="privacy_notice">Privacy notice (leave empty for the default text)</label>
        <textarea id="privacy_notice" name="privacy_notice" rows="6" maxlength="3000" class="w-full rounded-xl border border-stone-300 px-3 py-2">{{ old('privacy_notice', $settings->privacy_notice) }}</textarea>
        <button class="rounded-xl bg-forest px-5 py-2 text-white">Save settings</button>
    </form>
</x-layouts.manage>

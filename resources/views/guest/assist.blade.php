<x-layouts.guest :title="__('Request assistance')">
    <h1 class="text-2xl font-semibold text-forest">{{ __('How can we help?') }}</h1>
    @if ($errors->any())
        <div class="mt-3 rounded-lg border border-red-300 bg-red-50 p-3 text-sm text-red-800" role="alert">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>
    @endif
    <form method="POST" action="{{ route('assist.store') }}" class="mt-4 space-y-2" data-once>
        @csrf
        @foreach (App\Models\AssistanceRequest::TYPES as $v => $t)
            <label class="flex cursor-pointer gap-3 rounded-2xl border border-stone-300 bg-white p-4 has-[:checked]:border-forest has-[:checked]:ring-2 has-[:checked]:ring-forest/30">
                <input type="radio" name="type" value="{{ $v }}" class="mt-1" required @checked(old('type') === $v)>
                <span><span class="block font-semibold text-forest">{{ __($t['title']) }}</span>
                <span class="text-sm text-muted">{{ __($t['description']) }}</span></span>
            </label>
        @endforeach
        <label class="block pt-2 text-sm font-semibold" for="message">{{ __('Additional message') }} <span class="font-normal text-muted">({{ __('optional') }})</span></label>
        <textarea id="message" name="message" rows="3" maxlength="500" class="w-full rounded-xl border border-stone-300 px-3 py-2">{{ old('message') }}</textarea>
        <button type="submit" class="mt-2 w-full rounded-xl bg-forest py-3 font-semibold text-white">{{ __('Send request') }}</button>
    </form>
</x-layouts.guest>

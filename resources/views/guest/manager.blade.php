<x-layouts.guest :title="__('Call the manager')">
    <h1 class="text-2xl font-semibold text-forest">{{ __('Call the manager') }}</h1>
    @if ($tel)
        <p class="mt-2 text-muted">{{ __('Tap the button to call the manager now.') }}</p>
        <a href="{{ $tel }}" class="mt-5 flex items-center justify-center gap-2 rounded-xl bg-forest py-4 font-semibold text-white">
            <x-icon name="phone" /> {{ $phone }}
        </a>
    @else
        <p class="mt-3 rounded-xl border border-stone-300 bg-white p-4 text-muted">{{ __('The manager’s phone number is not available right now. Please request assistance instead.') }}</p>
    @endif
    <a href="{{ route('assist') }}" class="mt-4 block text-center text-sm text-forest underline">{{ __('Request assistance') }}</a>
</x-layouts.guest>

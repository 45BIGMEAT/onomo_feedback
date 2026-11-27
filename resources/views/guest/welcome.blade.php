<x-layouts.guest :title="__('Welcome')">
    <h1 class="text-2xl font-semibold text-forest">{{ __('Welcome to :name', ['name' => config('onomo.restaurant')]) }}</h1>
    <p class="mt-2 text-muted">{{ __('We would love to hear how your visit is going.') }}</p>

    <div class="mt-6 space-y-3">
        <a href="{{ route('feedback') }}" class="flex items-center gap-4 rounded-2xl bg-forest p-5 text-white">
            <x-icon name="star" class="h-7 w-7 shrink-0 text-gold" />
            <span><span class="block font-semibold">{{ __('Give feedback') }}</span>
            <span class="text-sm text-white/80">{{ __('Rate your visit, share a compliment or a concern.') }}</span></span>
        </a>
        <a href="{{ route('assist') }}" class="flex items-center gap-4 rounded-2xl border border-stone-300 bg-white p-5">
            <x-icon name="bell" class="h-7 w-7 shrink-0 text-gold-600" />
            <span><span class="block font-semibold text-forest">{{ __('Request assistance') }}</span>
            <span class="text-sm text-muted">{{ __('Ask for a waiter or other help at your table.') }}</span></span>
        </a>
        <a href="{{ route('manager') }}" class="flex items-center gap-4 rounded-2xl border border-stone-300 bg-white p-5">
            <x-icon name="phone" class="h-7 w-7 shrink-0 text-gold-600" />
            <span><span class="block font-semibold text-forest">{{ __('Call the manager') }}</span>
            <span class="text-sm text-muted">{{ __('Speak to the manager directly.') }}</span></span>
        </a>
    </div>
</x-layouts.guest>

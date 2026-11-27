<x-layouts.guest :title="__('Privacy')">
    <h1 class="text-2xl font-semibold text-forest">{{ __('Privacy') }}</h1>
    <div class="mt-3 space-y-3 text-sm leading-relaxed">
        @if ($settings->privacy_notice)
            <p class="whitespace-pre-line">{{ $settings->privacy_notice }}</p>
        @else
            <p>{{ __('We use your feedback to improve our service. Contact details are optional and are only seen by the hotel management. You may send feedback anonymously.') }}</p>
        @endif
    </div>
    <a href="{{ session('table_id') ? route('welcome') : route('table') }}" class="mt-6 inline-block text-sm text-forest underline">{{ __('Back') }}</a>
</x-layouts.guest>

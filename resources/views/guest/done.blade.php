<x-layouts.guest :title="__('Thank you')">
    <div class="mt-6 text-center">
        <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-forest text-white"><x-icon name="check" class="h-8 w-8" /></span>
        <h1 class="mt-4 text-2xl font-semibold text-forest">{{ $done['kind'] === 'feedback' ? __('Thank you for your feedback') : __('Your request has been sent') }}</h1>
        <p class="mt-2 text-muted">{{ $done['kind'] === 'feedback' ? __('Our team will read it carefully.') : __('A member of our team will come to your table shortly.') }}</p>
        <p class="mt-5 text-sm text-muted">{{ __('Reference number') }}</p>
        <p class="text-2xl font-bold tracking-widest text-forest">{{ $done['reference'] }}</p>
        <a href="{{ route('welcome') }}" class="mt-8 block rounded-xl bg-forest py-3 font-semibold text-white">{{ __('Back to start') }}</a>
    </div>
</x-layouts.guest>

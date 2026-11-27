<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title ?? config('onomo.restaurant') }} · {{ config('onomo.hotel') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-ivory font-sans text-charcoal antialiased">
<div class="mx-auto flex min-h-screen max-w-md flex-col px-4 pb-8">
    <header class="flex items-center justify-between py-4">
        <a href="{{ route('welcome') }}" class="leading-tight">
            <span class="block text-sm font-semibold tracking-wide text-forest">{{ config('onomo.hotel') }}</span>
            <span class="block text-xs text-muted">{{ config('onomo.restaurant') }}</span>
        </a>
        <form method="POST" action="{{ route('language') }}" class="flex gap-1 text-xs">
            @csrf
            @foreach (config('onomo.locales') as $code => $label)
                <button name="locale" value="{{ $code }}" type="submit" title="{{ $label }}"
                    class="rounded-full border px-2.5 py-1 font-medium {{ app()->getLocale() === $code ? 'border-forest bg-forest text-white' : 'border-stone-300 text-charcoal' }}">{{ strtoupper($code === 'rw' ? 'RW' : $code) }}</button>
            @endforeach
        </form>
    </header>

    @isset($table)
        <p class="mb-4 inline-flex w-fit items-center gap-2 rounded-full bg-forest/10 px-3 py-1 text-sm text-forest">
            <x-icon name="utensils" class="h-4 w-4" /> {{ __('Table') }} {{ $table->number }}
            <a href="{{ route('table') }}" class="underline">{{ __('Change') }}</a>
        </p>
    @endisset

    <main class="flex-1">{{ $slot }}</main>

    <footer class="mt-8 text-center text-xs text-muted">
        <a href="{{ route('privacy') }}" class="underline">{{ __('Privacy') }}</a>
    </footer>
</div>
</body>
</html>

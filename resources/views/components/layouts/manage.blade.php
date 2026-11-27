@props(['title' => 'Management'])
@php
    $nav = [
        ['manage.dashboard', 'Overview', 'layout-dashboard', 'manage.dashboard'],
        ['manage.feedback', 'Feedback', 'message', 'manage.feedback*'],
        ['manage.assistance', 'Assistance', 'bell', 'manage.assistance*'],
    ];
    if (auth()->check() && auth()->user()->can('admin')) {
        $nav[] = ['manage.staff.index', 'Staff', 'users', 'manage.staff*'];
        $nav[] = ['manage.settings', 'Settings', 'settings', 'manage.settings*'];
    }
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} · {{ config('onomo.hotel') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-ivory font-sans text-charcoal antialiased">
@auth
<div class="lg:flex">
    <aside id="drawer" class="fixed inset-y-0 left-0 z-20 hidden w-60 flex-col bg-forest p-4 text-white lg:static lg:flex lg:min-h-screen">
        <p class="px-2 pb-4 font-semibold">{{ config('onomo.hotel') }}<span class="block text-xs font-normal text-white/60">{{ __('Management') }}</span></p>
        <nav class="flex-1 space-y-1">
            @foreach ($nav as [$route, $label, $icon, $pattern])
                <a href="{{ route($route) }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm {{ request()->routeIs($pattern) ? 'bg-white/15 font-semibold' : 'text-white/80 hover:bg-white/10' }}">
                    <x-icon :name="$icon" class="h-4 w-4" /> {{ $label }}
                </a>
            @endforeach
        </nav>
        <div class="border-t border-white/20 pt-3 text-xs text-white/70">
            {{ auth()->user()->name }} · {{ auth()->user()->roleLabel() }}
            <form method="POST" action="{{ route('manage.logout') }}" class="mt-2">@csrf
                <button class="flex items-center gap-2 text-sm text-white"><x-icon name="log-out" class="h-4 w-4" /> {{ __('Sign out') }}</button>
            </form>
        </div>
    </aside>
    <div class="min-w-0 flex-1">
        <header class="flex items-center gap-3 border-b border-stone-200 bg-white px-4 py-3 lg:hidden">
            <button type="button" data-drawer aria-label="Menu"><x-icon name="menu" /></button>
            <span class="font-semibold text-forest">{{ $title }}</span>
        </header>
        <main class="mx-auto max-w-5xl p-4 lg:p-8">
            <h1 class="mb-5 hidden text-2xl font-semibold text-forest lg:block">{{ $title }}</h1>
            @if (session('status'))<p class="mb-4 rounded-lg border border-emerald-300 bg-emerald-50 p-3 text-sm text-emerald-900" role="status">{{ session('status') }}</p>@endif
            {{ $slot }}
        </main>
    </div>
</div>
@else
    <main class="mx-auto flex min-h-screen max-w-sm flex-col justify-center p-6">{{ $slot }}</main>
@endauth
</body>
</html>

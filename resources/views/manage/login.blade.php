<x-layouts.manage title="Staff sign in">
    <p class="text-center text-sm font-semibold text-forest">{{ config('onomo.hotel') }}</p>
    <h1 class="mt-1 text-center text-2xl font-semibold text-forest">Staff sign in</h1>
    <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-3" data-once>
        @csrf
        @error('email')<p class="rounded-lg border border-red-300 bg-red-50 p-3 text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
        <label class="block text-sm font-semibold" for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="w-full rounded-xl border border-stone-300 bg-white px-3 py-3">
        <label class="block text-sm font-semibold" for="password">Password</label>
        <input id="password" type="password" name="password" required autocomplete="current-password" class="w-full rounded-xl border border-stone-300 bg-white px-3 py-3">
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" value="1"> Keep me signed in</label>
        <button class="w-full rounded-xl bg-forest py-3 font-semibold text-white">Sign in</button>
    </form>
</x-layouts.manage>

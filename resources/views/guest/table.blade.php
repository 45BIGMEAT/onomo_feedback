<x-layouts.guest :title="__('Choose your table')">
    <h1 class="text-2xl font-semibold text-forest">{{ __('Welcome') }}</h1>
    <p class="mt-2 text-muted">{{ __('Please choose the number of your table to begin.') }}</p>

    @error('number')
        <p class="mt-4 rounded-lg border border-red-300 bg-red-50 p-3 text-sm text-red-800" role="alert">{{ $message }}</p>
    @enderror

    <form method="POST" action="{{ route('table.choose') }}" class="mt-6" data-once>
        @csrf
        <div class="grid grid-cols-4 gap-2">
            @foreach ($tables as $t)
                <button type="submit" name="number" value="{{ $t->number }}"
                    class="rounded-xl border border-stone-300 bg-white py-4 text-lg font-semibold text-forest active:bg-forest active:text-white">{{ $t->number }}</button>
            @endforeach
        </div>
    </form>

    <form method="POST" action="{{ route('table.choose') }}" class="mt-6 flex gap-2">
        @csrf
        <label for="number" class="sr-only">{{ __('Table number') }}</label>
        <input id="number" name="number" inputmode="numeric" maxlength="20" placeholder="{{ __('Table number') }}"
            class="min-w-0 flex-1 rounded-xl border border-stone-300 bg-white px-4 py-3">
        <button class="rounded-xl bg-forest px-5 py-3 font-semibold text-white">{{ __('Continue') }}</button>
    </form>
</x-layouts.guest>

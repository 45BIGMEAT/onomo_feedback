@php
    use App\Models\FeedbackSubmission as F;
    $step1Error = collect(array_keys(F::RATINGS))->contains(fn ($k) => $errors->has($k));
    $step2Error = $errors->hasAny(['type', 'category', 'comments', 'guest_name', 'guest_contact', 'photo', 'followups.*']);
@endphp
<x-layouts.guest :title="__('Give feedback')">
    <div class="mb-4 flex gap-2" aria-hidden="true">
        @foreach ([0, 1, 2] as $i)<span data-dot class="h-1.5 flex-1 rounded-full {{ $i === 0 ? 'bg-forest' : 'bg-stone-300' }}"></span>@endforeach
    </div>

    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-red-300 bg-red-50 p-3 text-sm text-red-800" role="alert">
            <ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form id="wizard" method="POST" action="{{ route('feedback.store') }}" enctype="multipart/form-data" data-once novalidate>
        @csrf
        <input type="hidden" name="form_token" value="{{ session('feedback_token') }}">

        {{-- Step 1: ratings --}}
        <section class="step active" @if ($step1Error) data-has-error @endif>
            <h1 class="text-xl font-semibold text-forest">{{ __('How was your visit?') }}</h1>
            <div class="mt-4 space-y-5">
                @foreach (F::RATINGS as $key => $r)
                    <div class="rounded-2xl border border-stone-200 bg-white p-4">
                        <p class="font-semibold">{{ __($r['title']) }}</p>
                        <p class="mb-2 text-sm text-muted">{{ __($r['description']) }}</p>
                        <x-stars :name="$key" :title="__($r['title'])" :low="F::LOW_RATING" :value="old($key)" />
                        <div id="follow-{{ $key }}" class="{{ (int) old($key) >= 1 && (int) old($key) <= F::LOW_RATING ? '' : 'hidden' }} mt-3">
                            <label class="text-sm text-muted" for="f-{{ $key }}">{{ __($r['followup']) }} ({{ __('optional') }})</label>
                            <textarea id="f-{{ $key }}" name="followups[{{ $key }}]" rows="2" maxlength="500"
                                class="mt-1 w-full rounded-xl border border-stone-300 px-3 py-2">{{ old('followups.'.$key) }}</textarea>
                        </div>
                    </div>
                @endforeach
            </div>
            <p class="step-error mt-3 hidden text-sm text-red-700" role="alert">{{ __('Please complete this step before continuing.') }}</p>
            <button type="button" data-next class="mt-5 w-full rounded-xl bg-forest py-3 font-semibold text-white">{{ __('Next') }}</button>
        </section>

        {{-- Step 2: details --}}
        <section class="step" @if ($step2Error) data-has-error @endif>
            <h2 class="text-xl font-semibold text-forest">{{ __('Tell us more') }}</h2>

            <fieldset class="mt-4">
                <legend class="mb-2 text-sm font-semibold">{{ __('Type of feedback') }}</legend>
                <div class="grid grid-cols-2 gap-2">
                    @foreach (F::TYPES as $v => $label)
                        <label class="cursor-pointer rounded-xl border border-stone-300 bg-white p-3 text-center text-sm has-[:checked]:border-forest has-[:checked]:bg-forest has-[:checked]:text-white">
                            <input type="radio" name="type" value="{{ $v }}" data-label="{{ __($label) }}" class="sr-only" @checked(old('type') === $v)>
                            {{ __($label) }}
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <label class="mt-4 block text-sm font-semibold" for="category">{{ __('Category') }} <span class="font-normal text-muted">({{ __('optional') }})</span></label>
            <select id="category" name="category" class="mt-1 w-full rounded-xl border border-stone-300 bg-white px-3 py-3">
                <option value="">—</option>
                @foreach (F::CATEGORIES as $v => $label)<option value="{{ $v }}" @selected(old('category') === $v)>{{ __($label) }}</option>@endforeach
            </select>

            <label class="mt-4 block text-sm font-semibold" for="comments">{{ __('Your message') }} <span class="font-normal text-muted">({{ __('required for complaints and suggestions') }})</span></label>
            <textarea id="comments" name="comments" rows="4" maxlength="2000" class="mt-1 w-full rounded-xl border border-stone-300 px-3 py-2">{{ old('comments') }}</textarea>

            <label class="mt-4 block text-sm font-semibold" for="photo">{{ __('Add a photo') }} <span class="font-normal text-muted">({{ __('optional') }})</span></label>
            <input id="photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-maxkb="{{ config('onomo.photo_kb') }}" class="mt-1 w-full text-sm">
            <p id="photo-error" class="mt-1 hidden text-sm text-red-700">{{ __('The photo must be :mb MB or smaller.', ['mb' => round(config('onomo.photo_kb') / 1024)]) }}</p>

            <div class="mt-5 rounded-2xl border border-stone-200 bg-white p-4">
                <p class="text-sm font-semibold">{{ __('Contact details') }} <span class="font-normal text-muted">({{ __('optional, only if you want us to reach you') }})</span></p>
                <input name="guest_name" data-contact value="{{ old('guest_name') }}" maxlength="100" placeholder="{{ __('Name') }}" class="mt-2 w-full rounded-xl border border-stone-300 px-3 py-2">
                <input name="guest_contact" data-contact value="{{ old('guest_contact') }}" maxlength="120" placeholder="{{ __('Email or phone number') }}" class="mt-2 w-full rounded-xl border border-stone-300 px-3 py-2">
                <label class="mt-3 flex items-center gap-2 text-sm"><input id="anonymous" type="checkbox" name="anonymous" value="1" @checked(old('anonymous'))> {{ __('Send anonymously') }}</label>
            </div>

            <p class="step-error mt-3 hidden text-sm text-red-700" role="alert">{{ __('Please choose a type and write a message if required.') }}</p>
            <div class="mt-5 flex gap-2">
                <button type="button" data-back class="rounded-xl border border-stone-300 px-5 py-3">{{ __('Back') }}</button>
                <button type="button" data-next class="flex-1 rounded-xl bg-forest py-3 font-semibold text-white">{{ __('Next') }}</button>
            </div>
        </section>

        {{-- Step 3: review --}}
        <section class="step">
            <h2 class="text-xl font-semibold text-forest">{{ __('Review and send') }}</h2>
            <div id="review" class="mt-3" data-l-type="{{ __('Type of feedback') }}" data-l-message="{{ __('Your message') }}"></div>
            <p class="mt-3 text-sm text-muted">{{ __('Your feedback goes to the restaurant team.') }}</p>
            <div class="mt-5 flex gap-2">
                <button type="button" data-back class="rounded-xl border border-stone-300 px-5 py-3">{{ __('Back') }}</button>
                <button type="submit" class="flex-1 rounded-xl bg-forest py-3 font-semibold text-white">{{ __('Submit feedback') }}</button>
            </div>
        </section>
    </form>
    <noscript><p class="mt-3 text-xs text-muted">{{ __('Fill in all sections above, then press Submit feedback.') }}</p></noscript>
</x-layouts.guest>

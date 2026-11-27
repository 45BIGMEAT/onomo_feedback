<?php

namespace App\Http\Controllers;

use App\Models\AssistanceRequest;
use App\Models\FeedbackSubmission;
use App\Models\RestaurantSetting;
use App\Models\RestaurantTable;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Everything a guest sees: table selection, welcome, feedback, assistance, call manager,
 * privacy and language. Guests never log in; the table is kept in the server-side session
 * and re-checked against the database on every request.
 */
class GuestController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            // Language chosen by the guest (kept in the session).
            new Middleware(function (Request $request, Closure $next) {
                $locale = $request->session()->get('locale');
                if (is_string($locale) && array_key_exists($locale, config('onomo.locales'))) {
                    app()->setLocale($locale);
                }

                return $next($request);
            }),

            // A valid, active table is required for everything except choosing one.
            new Middleware(function (Request $request, Closure $next) {
                $id = $request->session()->get('table_id');
                $table = $id ? RestaurantTable::where('is_active', true)->find($id) : null;

                if (! $table) {
                    $request->session()->forget(['table_id', 'done']);

                    return redirect()->route('table');
                }

                $request->attributes->set('table', $table);
                view()->share('table', $table);

                return $next($request);
            }, except: ['home', 'table', 'chooseTable', 'language', 'privacy']),
        ];
    }

    public function home(): RedirectResponse
    {
        return redirect()->route('welcome');
    }

    // ---- table ---------------------------------------------------------

    public function table(): View
    {
        $tables = RestaurantTable::where('is_active', true)->get()->sortBy('number', SORT_NATURAL)->values();

        return view('guest.table', compact('tables'));
    }

    public function chooseTable(Request $request): RedirectResponse
    {
        $number = trim((string) $request->input('number'));
        $table = $number === '' ? null : RestaurantTable::where('is_active', true)->where('number', $number)->first();

        if (! $table) {
            return redirect()->route('table')->withErrors(['number' => __('We could not find an active table with those details. Please check and try again.')]);
        }

        $request->session()->regenerate();
        $request->session()->put('table_id', $table->id);
        $request->session()->forget(['done', 'feedback_token']);

        return redirect()->route('welcome');
    }

    public function welcome(): View
    {
        return view('guest.welcome');
    }

    public function language(Request $request): RedirectResponse
    {
        $request->validate(['locale' => ['required', Rule::in(array_keys(config('onomo.locales')))]]);
        $request->session()->put('locale', $request->input('locale'));

        return back();
    }

    public function privacy(): View
    {
        return view('guest.privacy', ['settings' => RestaurantSetting::current()]);
    }

    public function manager(): View
    {
        $settings = RestaurantSetting::current();

        return view('guest.manager', ['phone' => $settings->manager_phone, 'tel' => $settings->telUri()]);
    }

    // ---- feedback --------------------------------------------------------

    public function feedbackForm(Request $request): View
    {
        // One-time token: a repeated submit of the same form cannot create a duplicate.
        $request->session()->put('feedback_token', (string) Str::uuid());

        return view('guest.feedback');
    }

    public function feedbackStore(Request $request): RedirectResponse
    {
        $token = $request->session()->get('feedback_token');
        if (! $token || ! hash_equals($token, (string) $request->input('form_token'))) {
            return redirect()->route($request->session()->has('done') ? 'done' : 'feedback');
        }

        $rules = [
            'type' => ['required', Rule::in(array_keys(FeedbackSubmission::TYPES))],
            'category' => ['nullable', Rule::in(array_keys(FeedbackSubmission::CATEGORIES))],
            'comments' => [
                Rule::requiredIf(in_array($request->input('type'), ['complaint', 'suggestion'], true)),
                'nullable', 'string', 'max:2000',
            ],
            'guest_name' => ['nullable', 'string', 'max:100'],
            'guest_contact' => ['nullable', 'string', 'max:120', function ($attribute, $value, $fail) {
                if ($value && ! filter_var($value, FILTER_VALIDATE_EMAIL) && ! preg_match('/^\+?[0-9][0-9\s().-]{5,19}$/', $value)) {
                    $fail(__('Please enter a valid email address or phone number.'));
                }
            }],
            'anonymous' => ['nullable', 'boolean'],
            'followups' => ['nullable', 'array'],
            'followups.*' => ['nullable', 'string', 'max:500'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.config('onomo.photo_kb')],
        ];
        foreach (array_keys(FeedbackSubmission::RATINGS) as $key) {
            $rules[$key] = ['required', 'integer', 'between:1,5'];
        }

        $attributes = [
            'type' => __('Type of feedback'), 'category' => __('Category'), 'comments' => __('Your message'),
            'guest_name' => __('Name'), 'guest_contact' => __('Email or phone number'), 'photo' => __('Add a photo'),
        ];
        foreach (FeedbackSubmission::RATINGS as $key => $rating) {
            $attributes[$key] = __($rating['title']);
        }

        $data = $request->validate($rules, [
            'required' => __('Please complete the :attribute field.'),
            'integer' => __('The :attribute must be a whole number.'),
            'between.numeric' => __('Please choose a rating from 1 to 5 for :attribute.'),
            'in' => __('Please choose a valid option for :attribute.'),
            'string' => __('The :attribute is not valid.'),
            'max.string' => __('The :attribute is too long (maximum :max).'),
            'max.file' => __('The photo must be :mb MB or smaller.', ['mb' => round(config('onomo.photo_kb') / 1024)]),
            'mimes' => __('The :attribute must be a JPG, PNG or WebP image.'),
            'file' => __('The :attribute must be a file.'),
            'uploaded' => __('The photo could not be uploaded. Please try again.'),
        ], $attributes);

        $request->session()->forget('feedback_token');

        $anonymous = $request->boolean('anonymous');

        // Keep follow-up answers only for areas that were rated low.
        $followups = [];
        foreach (FeedbackSubmission::RATINGS as $key => $rating) {
            $answer = trim((string) ($data['followups'][$key] ?? ''));
            if ($answer !== '' && $data[$key] <= FeedbackSubmission::LOW_RATING) {
                $followups[$key] = $answer;
            }
        }

        $submission = FeedbackSubmission::create([
            'reference' => $this->reference('FB-', FeedbackSubmission::class),
            'restaurant_table_id' => $request->attributes->get('table')->id,
            'type' => $data['type'],
            'category' => $data['category'] ?? null,
            'comments' => filled($data['comments'] ?? null) ? trim($data['comments']) : null,
            'followups' => $followups ?: null,
            'guest_name' => $anonymous ? null : (filled($data['guest_name'] ?? null) ? trim($data['guest_name']) : null),
            'guest_contact' => $anonymous ? null : (filled($data['guest_contact'] ?? null) ? trim($data['guest_contact']) : null),
            'locale' => app()->getLocale(),
            'photo_path' => $request->file('photo')?->store('feedback', 'local'), // private disk
            'status' => 'new',
        ] + array_intersect_key($data, FeedbackSubmission::RATINGS));

        $request->session()->put('done', ['kind' => 'feedback', 'reference' => $submission->reference, 'table' => $submission->restaurant_table_id]);

        return redirect()->route('done');
    }

    // ---- assistance --------------------------------------------------------

    public function assistForm(): View
    {
        return view('guest.assist');
    }

    public function assistStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(AssistanceRequest::TYPES))],
            'message' => ['nullable', 'string', 'max:500'],
        ], [
            'required' => __('Please complete the :attribute field.'),
            'in' => __('Please choose a valid option for :attribute.'),
            'max.string' => __('The :attribute is too long (maximum :max).'),
        ], ['type' => __('How can we help?'), 'message' => __('Additional message')]);

        $assistance = AssistanceRequest::create([
            'reference' => $this->reference('AR-', AssistanceRequest::class),
            'restaurant_table_id' => $request->attributes->get('table')->id,
            'type' => $data['type'],
            'message' => filled($data['message'] ?? null) ? trim($data['message']) : null,
            'status' => 'received',
        ]);

        $request->session()->put('done', ['kind' => 'assistance', 'reference' => $assistance->reference, 'table' => $assistance->restaurant_table_id]);

        return redirect()->route('done');
    }

    // ---- confirmation (feedback and assistance) -------------------------------

    public function done(Request $request): View|RedirectResponse
    {
        $done = $request->session()->get('done');

        // A confirmation belongs to the table it was made at; never show it for another table.
        if (! $done || $done['table'] !== $request->attributes->get('table')->id) {
            $request->session()->forget('done');

            return redirect()->route('welcome');
        }

        return view('guest.done', ['done' => $done]);
    }

    private function reference(string $prefix, string $model): string
    {
        do {
            $code = $prefix.strtoupper(Str::random(6));
            $code = strtr($code, ['O' => 'X', '0' => '7', 'I' => 'Y', '1' => '8']); // no look-alike characters
        } while ($model::where('reference', $code)->exists());

        return $code;
    }
}

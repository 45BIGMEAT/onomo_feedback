<?php

namespace App\Http\Controllers;

use App\Models\AssistanceRequest;
use App\Models\FeedbackSubmission;
use App\Models\RestaurantSetting;
use App\Models\User;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Login, dashboard, feedback, assistance and settings for hotel staff. */
class ManagementController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware(function (Request $request, Closure $next) {
                $user = $request->user();
                if ($user && ! $user->is_active) { // deactivated while signed in
                    Auth::logout();
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();

                    return redirect()->route('login');
                }
                $response = $next($request);
                $response->headers->set('Cache-Control', 'no-store, private');

                return $response;
            }),
        ];
    }

    public function loginForm(Request $request): View|RedirectResponse
    {
        return Auth::check() ? redirect()->route('manage.dashboard') : view('manage.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required']]);

        if (! Auth::attempt($credentials + ['is_active' => true], $request->boolean('remember'))) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'These credentials do not match an active account.']);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('manage.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function dashboard(Request $request): View
    {
        $days = $request->query('range') === '7' ? 7 : 30;
        $now = now();

        $total = FeedbackSubmission::count();
        $last30 = FeedbackSubmission::where('created_at', '>=', $now->copy()->subDays(30))->count();
        $prev30 = FeedbackSubmission::whereBetween('created_at', [$now->copy()->subDays(60), $now->copy()->subDays(30)])->count();
        $trend = $prev30 > 0 ? round((($last30 - $prev30) / $prev30) * 100) : null;
        $average = FeedbackSubmission::avg('overall_satisfaction');
        $attention = FeedbackSubmission::where('created_at', '>=', $now->copy()->subDays(30))
            ->where('overall_satisfaction', '<=', FeedbackSubmission::LOW_RATING)->count();

        // Feedback per day, zero-filled.
        $counts = FeedbackSubmission::where('created_at', '>=', $now->copy()->subDays($days - 1)->startOfDay())
            ->get(['created_at'])->groupBy(fn ($f) => $f->created_at->format('Y-m-d'))->map->count();
        $series = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $day = $now->copy()->subDays($i);
            $series[] = ['label' => $day->format('d M'), 'count' => (int) ($counts[$day->format('Y-m-d')] ?? 0)];
        }

        return view('manage.dashboard', [
            'total' => $total, 'last30' => $last30, 'trend' => $trend,
            'average' => $average ? round($average, 1) : null, 'attention' => $attention,
            'recent' => FeedbackSubmission::with('table')->latest()->limit(6)->get(),
            'openAssistance' => AssistanceRequest::where('status', '!=', 'done')->count(),
            'series' => $series, 'days' => $days,
        ]);
    }

    // ---- feedback -------------------------------------------------------------

    public function feedbackIndex(Request $request): View
    {
        $q = FeedbackSubmission::with('table')->latest();
        foreach (['type' => FeedbackSubmission::TYPES, 'status' => FeedbackSubmission::STATUSES] as $field => $allowed) {
            if (array_key_exists((string) $request->query($field), $allowed)) {
                $q->where($field, $request->query($field));
            }
        }
        if ($request->filled('rating') && in_array((int) $request->query('rating'), [1, 2, 3, 4, 5], true)) {
            $q->where('overall_satisfaction', (int) $request->query('rating'));
        }
        if ($request->filled('q')) {
            $term = '%'.addcslashes(trim($request->query('q')), '%_\\').'%';
            $q->where(fn ($w) => $w->where('reference', 'like', $term)->orWhere('comments', 'like', $term));
        }

        return view('manage.feedback-index', ['items' => $q->paginate(15)->withQueryString()]);
    }

    public function feedbackShow(FeedbackSubmission $feedback): View
    {
        return view('manage.feedback-show', ['item' => $feedback->load('table')]);
    }

    public function feedbackStatus(Request $request, FeedbackSubmission $feedback): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(FeedbackSubmission::STATUSES))]]);
        $feedback->update($data);

        return back()->with('status', 'Status updated.');
    }

    public function photo(FeedbackSubmission $feedback): StreamedResponse
    {
        abort_unless($feedback->photo_path && Storage::disk('local')->exists($feedback->photo_path), 404);

        return Storage::disk('local')->response($feedback->photo_path, null, [
            'X-Content-Type-Options' => 'nosniff', 'Content-Disposition' => 'inline',
        ]);
    }

    // ---- assistance -------------------------------------------------------------

    public function assistanceIndex(Request $request): View
    {
        $q = AssistanceRequest::with('table')->orderByRaw("status = 'done'")->latest();
        if (array_key_exists((string) $request->query('status'), AssistanceRequest::STATUSES)) {
            $q->where('status', $request->query('status'));
        }

        return view('manage.assistance', ['items' => $q->paginate(20)->withQueryString()]);
    }

    public function assistanceStatus(Request $request, AssistanceRequest $assistance): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(AssistanceRequest::STATUSES))]]);
        $assistance->update($data);

        return back()->with('status', 'Request updated.');
    }

    // ---- settings (administrators) ------------------------------------------------

    public function settingsForm(): View
    {
        return view('manage.settings', ['settings' => RestaurantSetting::current()]);
    }

    public function settingsSave(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'manager_phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9][0-9\s().-]{5,19}$/'],
            'privacy_notice' => ['nullable', 'string', 'max:3000'],
        ]);
        RestaurantSetting::current()->update($data);

        return back()->with('status', 'Settings saved.');
    }
}

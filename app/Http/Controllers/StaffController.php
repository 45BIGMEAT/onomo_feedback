<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** Staff accounts. Routes are limited to administrators (can:admin). */
class StaffController extends Controller
{
    public function index(): View
    {
        return view('manage.staff-index', ['users' => User::orderBy('name')->get()]);
    }

    public function create(): View
    {
        return view('manage.staff-form', ['user' => new User]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'password' => ['required', Password::min(10)->letters()->numbers()],
        ]);

        $user = new User(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password']]);
        $user->forceFill(['role' => $data['role'], 'is_active' => true])->save();

        return redirect()->route('manage.staff.index')->with('status', 'Account created.');
    }

    public function edit(User $user): View
    {
        return view('manage.staff-form', compact('user'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'is_active' => ['nullable', 'boolean'],
            'password' => ['nullable', Password::min(10)->letters()->numbers()],
        ]);

        $active = $request->boolean('is_active');
        if ($user->is($request->user()) && ($data['role'] !== 'administrator' || ! $active)) {
            return back()->withInput()->withErrors(['role' => 'You cannot demote or deactivate your own account.']);
        }

        $user->fill(['name' => $data['name'], 'email' => $data['email']]);
        if (filled($data['password'] ?? null)) {
            $user->password = $data['password'];
        }
        $user->forceFill(['role' => $data['role'], 'is_active' => $active])->save();

        // Deactivation or a new password ends that person's open sessions.
        if (! $active || filled($data['password'] ?? null)) {
            if (! $user->is($request->user())) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
        }

        return redirect()->route('manage.staff.index')->with('status', 'Account updated.');
    }
}

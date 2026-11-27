@php $editing = $user->exists; @endphp
<x-layouts.manage :title="$editing ? 'Edit staff member' : 'Add staff member'">
    @if ($errors->any())<div class="mb-4 rounded-lg border border-red-300 bg-red-50 p-3 text-sm text-red-800" role="alert">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif
    <form method="POST" action="{{ $editing ? route('manage.staff.update', $user) : route('manage.staff.store') }}" class="max-w-md space-y-3 rounded-2xl border border-stone-200 bg-white p-5" data-once>
        @csrf @if ($editing) @method('PUT') @endif
        <label class="block text-sm font-semibold" for="name">Name</label>
        <input id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="100" class="w-full rounded-xl border border-stone-300 px-3 py-2">
        <label class="block text-sm font-semibold" for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required maxlength="150" class="w-full rounded-xl border border-stone-300 px-3 py-2">
        <label class="block text-sm font-semibold" for="role">Role</label>
        <select id="role" name="role" class="w-full rounded-xl border border-stone-300 px-3 py-2">@foreach (App\Models\User::ROLES as $v => $l)<option value="{{ $v }}" @selected(old('role', $user->role ?: 'staff') === $v)>{{ $l }}</option>@endforeach</select>
        <label class="block text-sm font-semibold" for="password">{{ $editing ? 'New password (leave empty to keep)' : 'Password' }}</label>
        <input id="password" type="password" name="password" autocomplete="new-password" @required(! $editing) class="w-full rounded-xl border border-stone-300 px-3 py-2">
        <p class="text-xs text-muted">At least 10 characters, with letters and numbers.</p>
        @if ($editing)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active))> Account is active</label>@endif
        <div class="flex gap-2 pt-2"><button class="rounded-xl bg-forest px-5 py-2 text-white">Save</button><a href="{{ route('manage.staff.index') }}" class="rounded-xl border border-stone-300 px-5 py-2">Cancel</a></div>
    </form>
</x-layouts.manage>

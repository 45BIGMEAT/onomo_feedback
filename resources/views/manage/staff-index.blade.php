<x-layouts.manage title="Staff accounts">
    <a href="{{ route('manage.staff.create') }}" class="mb-4 inline-flex items-center gap-2 rounded-xl bg-forest px-4 py-2 text-white"><x-icon name="plus" class="h-4 w-4" /> Add staff member</a>
    <div class="overflow-x-auto rounded-2xl border border-stone-200 bg-white">
        <table class="w-full min-w-[30rem] text-left text-sm">
            <thead class="bg-stone-50 text-xs text-muted"><tr><th class="p-3">Name</th><th class="p-3">Email</th><th class="p-3">Role</th><th class="p-3">Status</th><th class="p-3"></th></tr></thead>
            <tbody class="divide-y divide-stone-100">
            @foreach ($users as $u)
                <tr><td class="p-3 font-semibold">{{ $u->name }}</td><td class="p-3">{{ $u->email }}</td><td class="p-3">{{ $u->roleLabel() }}</td>
                    <td class="p-3">{{ $u->is_active ? 'Active' : 'Inactive' }}</td><td class="p-3"><a class="text-forest underline" href="{{ route('manage.staff.edit', $u) }}">Edit</a></td></tr>
            @endforeach
            </tbody>
        </table>
    </div>
</x-layouts.manage>

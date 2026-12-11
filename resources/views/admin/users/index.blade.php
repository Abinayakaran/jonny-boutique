<x-layouts.admin title="Team & roles" heading="Team & roles" subheading="Give each person only the access they need. Every change is recorded in the activity log.">
    <x-slot:actions><a href="{{ route('admin.users.create') }}" class="btn-primary btn-sm"><x-icon name="plus" class="size-4" /> Add team member</a></x-slot:actions>

    <div class="admin-card overflow-x-auto">
        <table class="admin-table">
            <thead><tr><th>Name</th><th>Role</th><th>Two-factor</th><th>Last sign-in</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead>
            <tbody>
                @foreach ($users as $u)
                    <tr @class(['opacity-60' => ! $u->is_active])>
                        <td><a href="{{ route('admin.users.edit', $u) }}" class="font-semibold hover:text-brand-700">{{ $u->name }}</a>@if ($u->is(auth()->user()))<span class="badge-grey ml-1">You</span>@endif<p class="text-xs text-muted">{{ $u->email }}</p></td>
                        <td>{{ $u->role->label() }}</td>
                        <td>@if ($u->hasTwoFactorEnabled())<span class="badge-green"><x-icon name="shield" class="size-3" /> On</span>@else<span class="badge-amber">Not set up</span>@endif</td>
                        <td class="text-muted">{{ $u->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                        <td><span @class(['badge-green' => $u->is_active, 'badge-grey' => ! $u->is_active])>{{ $u->is_active ? 'Active' : 'Disabled' }}</span></td>
                        <td class="text-right"><a href="{{ route('admin.users.edit', $u) }}" class="rounded-md p-1.5 text-muted hover:bg-sand" aria-label="Edit {{ $u->name }}"><x-icon name="edit" class="inline size-4" /></a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <section class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-4" aria-label="Role permissions">
        @foreach (\App\Enums\Role::cases() as $role)
            <div class="admin-card p-4">
                <p class="font-semibold">{{ $role->label() }}</p>
                <p class="mt-1 text-xs text-muted">{{ $role->description() }}</p>
            </div>
        @endforeach
    </section>
</x-layouts.admin>

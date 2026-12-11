@php $editing = $user->exists; $self = $editing && $user->is(auth()->user()); @endphp
<x-layouts.admin :title="$editing ? 'Edit · '.$user->name : 'New team member'" :heading="$editing ? $user->name : 'Add a team member'">
    <x-slot:breadcrumb><a href="{{ route('admin.users.index') }}" class="hover:text-brand-700">Team &amp; roles</a> / {{ $editing ? 'Edit' : 'New' }}</x-slot:breadcrumb>

    <div class="grid gap-6 xl:grid-cols-[1fr_340px]">
        <form method="POST" action="{{ $editing ? route('admin.users.update', $user) : route('admin.users.store') }}" class="admin-card space-y-5 p-5" novalidate>
            @csrf @if ($editing) @method('PUT') @endif
            <div class="grid gap-4 sm:grid-cols-2">
                <x-admin.field name="name" label="Full name" :value="$user->name" required maxlength="100" autocomplete="off" />
                <x-admin.field name="email" type="email" label="Email" :value="$user->email" required maxlength="190" autocomplete="off" />
            </div>
            <fieldset>
                <legend class="admin-label">Role</legend>
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach (\App\Enums\Role::cases() as $role)
                        <label class="flex cursor-pointer gap-3 rounded-lg border border-line p-3 has-[:checked]:border-brand-700 has-[:checked]:bg-brand-50">
                            <input type="radio" name="role" value="{{ $role->value }}" class="mt-1 accent-brand-700" @checked(old('role', $user->role?->value) === $role->value)>
                            <span><span class="block text-sm font-semibold">{{ $role->label() }}</span><span class="text-xs text-muted">{{ $role->description() }}</span></span>
                        </label>
                    @endforeach
                </div>
                @error('role')<p class="admin-error">{{ $message }}</p>@enderror
            </fieldset>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-admin.field name="password" type="password" :label="$editing ? 'New password (optional)' : 'Temporary password'" :required="! $editing" autocomplete="new-password" help="12+ characters, upper & lower case and a number. Checked against known data breaches." />
                <x-admin.field name="password_confirmation" type="password" label="Confirm password" autocomplete="new-password" />
            </div>
            <x-admin.checkbox name="is_active" label="Account active" help="Disabled accounts are signed out immediately and can't sign in." :checked="$user->is_active" />
            <div class="flex justify-end"><button type="submit" class="btn-primary">{{ $editing ? 'Save' : 'Create account' }}</button></div>
        </form>

        @if ($editing)
            <aside class="space-y-4">
                <section class="admin-card p-5 text-sm">
                    <h2 class="font-semibold">Two-factor sign-in</h2>
                    @if ($user->hasTwoFactorEnabled())
                        <p class="mt-1 text-muted">Enabled {{ $user->two_factor_confirmed_at?->diffForHumans() }}.</p>
                        @unless ($self)
                            <form method="POST" action="{{ route('admin.users.reset-2fa', $user) }}" class="mt-3" x-data="confirmSubmit" data-message="Reset {{ $user->name }}'s two-factor? They will need to set it up again." @submit="check">
                                @csrf @method('DELETE')
                                <button class="btn-ghost btn-sm">Reset (lost device)</button>
                            </form>
                        @endunless
                    @else
                        <p class="mt-1 text-muted">Not set up yet. {{ config('admin.require_two_factor') ? 'They will be asked to set it up on their next sign-in.' : '' }}</p>
                    @endif
                </section>
                <section class="admin-card p-5 text-sm text-muted">
                    <p>Created {{ $user->created_at->format('j M Y') }}</p>
                    <p>Last sign-in {{ $user->last_login_at?->format('j M Y, g:i a') ?? 'never' }}</p>
                    @can('audit.view')<a href="{{ route('admin.activity', ['user' => $user->id]) }}" class="mt-2 inline-block font-semibold text-brand-700 hover:underline">View their activity</a>@endcan
                </section>
                @unless ($self)
                    <form method="POST" action="{{ route('admin.users.destroy', $user) }}" x-data="confirmSubmit" data-message="Delete {{ $user->name }}'s account? Their activity history is kept." @submit="check">
                        @csrf @method('DELETE')
                        <button class="btn-danger btn-sm w-full"><x-icon name="trash" class="size-4" /> Delete account</button>
                    </form>
                @endunless
            </aside>
        @endif
    </div>
</x-layouts.admin>

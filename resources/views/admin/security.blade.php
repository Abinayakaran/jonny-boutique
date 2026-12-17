<x-layouts.admin title="My security" heading="My security" subheading="Your password and account.">
    <div class="grid max-w-xl gap-6">
        <section class="admin-card" aria-labelledby="h-pw">
            <div class="admin-card-head"><h2 id="h-pw" class="font-semibold">Change password</h2></div>
            <form method="POST" action="{{ route('user-password.update') }}" class="space-y-4 p-5" novalidate>
                @csrf @method('PUT')
                @foreach (['current_password' => ['Current password', 'current-password'], 'password' => ['New password', 'new-password'], 'password_confirmation' => ['Confirm new password', 'new-password']] as $field => [$label, $ac])
                    <div>
                        <label for="pw-{{ $field }}" class="admin-label">{{ $label }}</label>
                        <input id="pw-{{ $field }}" type="password" name="{{ $field }}" autocomplete="{{ $ac }}" required class="admin-input">
                        @error($field, 'updatePassword')<p class="admin-error">{{ $message }}</p>@enderror
                    </div>
                @endforeach
                <p class="admin-help">12+ characters with upper and lower case letters and a number.</p>
                <button class="btn-primary btn-sm">Update password</button>
            </form>
        </section>
    </div>

    <section class="admin-card mt-6 p-5 text-sm">
        <h2 class="font-semibold">Account</h2>
        <dl class="mt-2 grid gap-2 sm:grid-cols-3">
            <div><dt class="text-muted">Email</dt><dd>{{ $user->email }}</dd></div>
            <div><dt class="text-muted">Role</dt><dd>{{ $user->role->label() }}</dd></div>
            <div><dt class="text-muted">Last sign-in</dt><dd>{{ $user->last_login_at?->format('j M Y, g:i a') ?? '—' }}</dd></div>
        </dl>
    </section>
</x-layouts.admin>

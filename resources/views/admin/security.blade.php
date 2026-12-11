@php
    $pending = $user->two_factor_secret && ! $user->two_factor_confirmed_at;
    $enabled = $user->hasTwoFactorEnabled();
    $justConfirmed = session('status') === 'two-factor-authentication-confirmed' || session('status') === 'recovery-codes-generated';
    $required = config('admin.require_two_factor');
@endphp
<x-layouts.admin title="My security" heading="My security" subheading="Your password and two-factor sign-in.">
    <div class="grid gap-6 xl:grid-cols-2">
        <section class="admin-card" aria-labelledby="h-2fa">
            <div class="admin-card-head">
                <h2 id="h-2fa" class="font-semibold">Two-factor authentication</h2>
                @if ($enabled)<span class="badge-green"><x-icon name="shield" class="size-3" /> On</span>@else<span class="badge-amber">Off</span>@endif
            </div>
            <div class="space-y-4 p-5 text-sm">
                @if (! $enabled && ! $pending)
                    <p class="text-muted">Protect your account with a 6-digit code from an authenticator app (Google Authenticator, Microsoft Authenticator, 1Password, Authy…) in addition to your password.@if ($required) <strong class="text-ink">Required for all admin accounts.</strong>@endif</p>
                    <form method="POST" action="{{ route('two-factor.enable') }}">
                        @csrf
                        <button class="btn-primary btn-sm"><x-icon name="shield" class="size-4" /> Set up two-factor</button>
                    </form>
                @elseif ($pending)
                    <ol class="list-decimal space-y-1 pl-5 text-muted">
                        <li>Open your authenticator app and scan this QR code.</li>
                        <li>Enter the 6-digit code it shows to finish.</li>
                    </ol>
                    <div class="inline-block rounded-xl border border-line bg-white p-3 [&_svg]:size-48">{!! $user->twoFactorQrCodeSvg() !!}</div>
                    <details class="text-xs text-muted">
                        <summary class="cursor-pointer font-semibold">Can't scan? Enter the key manually</summary>
                        <code class="mt-2 block break-all rounded bg-sand px-3 py-2 font-mono text-ink">{{ decrypt($user->two_factor_secret) }}</code>
                    </details>
                    <form method="POST" action="{{ route('two-factor.confirm') }}" class="flex flex-wrap items-end gap-2">
                        @csrf
                        <div>
                            <label for="tf-code" class="admin-label">Code</label>
                            <input id="tf-code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]*" required class="admin-input w-40 text-center tracking-[0.4em]" autofocus>
                        </div>
                        <button class="btn-primary h-10 min-h-10">Confirm</button>
                    </form>
                    @error('code', 'confirmTwoFactorAuthentication')<p class="admin-error">{{ $message }}</p>@enderror
                @else
                    <p class="text-muted">Two-factor sign-in is active. Keep your recovery codes somewhere safe (a password manager or printed copy) — each works once if you lose your phone.</p>
                    @if ($justConfirmed)
                        <div class="rounded-xl border border-amber-300 bg-amber-50 p-4">
                            <p class="font-semibold text-amber-900">Save these recovery codes now</p>
                            <ul class="mt-2 grid grid-cols-2 gap-1 font-mono text-xs">
                                @foreach ($user->recoveryCodes() as $code)<li>{{ $code }}</li>@endforeach
                            </ul>
                        </div>
                    @endif
                    <div class="flex flex-wrap gap-2">
                        <form method="POST" action="{{ route('two-factor.regenerate-recovery-codes') }}">
                            @csrf
                            <button class="btn-ghost btn-sm">{{ $justConfirmed ? 'Regenerate codes' : 'Show new recovery codes' }}</button>
                        </form>
                        @unless ($required)
                            <form method="POST" action="{{ route('two-factor.disable') }}" x-data="confirmSubmit" data-message="Turn off two-factor sign-in?" @submit="check">
                                @csrf @method('DELETE')
                                <button class="btn-ghost btn-sm text-deal">Turn off</button>
                            </form>
                        @endunless
                    </div>
                @endif
            </div>
        </section>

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

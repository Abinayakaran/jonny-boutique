<x-layouts.admin-auth title="Sign in" intro="Sign in to manage the catalogue, marketplace links and analytics.">
    <form method="POST" action="{{ route('login') }}" class="space-y-4" novalidate>
        @csrf
        <x-admin.field name="email" type="email" label="Email" required autocomplete="username" autofocus inputmode="email" />
        <div>
            <div class="flex items-center justify-between">
                <label for="f-password" class="admin-label">Password</label>
                <a href="{{ route('password.request') }}" class="mb-1 text-xs font-semibold text-brand-700 hover:underline">Forgot password?</a>
            </div>
            <input id="f-password" name="password" type="password" class="admin-input" required autocomplete="current-password">
            @error('password')<p class="admin-error">{{ $message }}</p>@enderror
        </div>
        <label class="flex items-center gap-2 text-sm text-muted">
            <input type="checkbox" name="remember" value="1" class="size-4 rounded accent-brand-700"> Keep me signed in on this device
        </label>
        <button type="submit" class="btn-primary w-full">Sign in</button>
    </form>
</x-layouts.admin-auth>

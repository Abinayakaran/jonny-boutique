<x-account.auth-card :seo="$seo" title="Set a new password" subtitle="Enter the code from your email and choose a new password.">
    <form method="POST" action="{{ route('account.reset') }}" class="mt-2 space-y-4" novalidate>
        @csrf
        <p class="text-[15px] text-ink">Code sent to <strong>{{ $email }}</strong>.</p>
        <div>
            <label for="code" class="text-sm font-semibold text-ink">6-digit code</label>
            <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required class="mt-1.5 h-14 w-full rounded-xl border-2 border-brand-200 bg-white px-4 text-center font-mono text-2xl font-bold tracking-[0.5em] text-ink focus:border-brand-800 focus:outline-none" @error('code') aria-invalid="true" aria-describedby="code-error" @enderror>
            @error('code')<p id="code-error" class="mt-1 text-sm font-semibold text-[#b91c1c]" role="alert">{{ $message }}</p>@enderror
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label for="password" class="text-sm font-semibold text-ink">New password</label><input id="password" name="password" type="password" autocomplete="new-password" required class="mt-1.5 h-12 w-full rounded-xl border-2 border-brand-200 bg-white px-4 text-[15px] text-ink focus:border-brand-800 focus:outline-none aria-[invalid=true]:border-[#dc2626]"></div>
            <div><label for="password_confirmation" class="text-sm font-semibold text-ink">Confirm password</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required class="mt-1.5 h-12 w-full rounded-xl border-2 border-brand-200 bg-white px-4 text-[15px] text-ink focus:border-brand-800 focus:outline-none aria-[invalid=true]:border-[#dc2626]"></div>
        </div>
        <p class="-mt-2 text-xs text-muted">At least 8 characters, with letters and numbers.</p>
        @error('password')<p class="text-sm font-semibold text-[#b91c1c]">{{ $message }}</p>@enderror
        <button type="submit" class="btn min-h-13 w-full gap-2 rounded-full bg-gold-shine shine-sweep text-base font-bold text-brand-900 shadow-card hover:brightness-105">Save new password <x-icon name="check" class="size-4" /></button>
    </form>
    <p class="mt-6 text-center text-sm"><a href="{{ route('account.forgot') }}" class="font-semibold text-brand-700 hover:underline">Send the code again</a></p>
</x-account.auth-card>

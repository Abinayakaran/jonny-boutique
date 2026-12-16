<x-account.auth-card :seo="$seo" title="Verify your email" subtitle="One last step: enter the code we emailed you.">
    <p class="text-[15px] text-ink">We sent a 6-digit code to <strong>{{ $email }}</strong>. It expires in {{ \App\Services\Account\OtpService::TTL_MINUTES }} minutes.</p>
    <form method="POST" action="{{ $action }}" class="mt-5 space-y-4" novalidate>
        @csrf
        <div>
            <label for="code" class="text-sm font-semibold text-ink">Verification code</label>
            <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" required autofocus class="mt-1.5 h-14 w-full rounded-xl border-2 border-brand-200 bg-white px-4 text-center font-mono text-2xl font-bold tracking-[0.5em] text-ink focus:border-brand-800 focus:outline-none" @error('code') aria-invalid="true" aria-describedby="code-error" @enderror>
            @error('code')<p id="code-error" class="mt-1 text-sm font-semibold text-[#b91c1c]" role="alert">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="btn min-h-13 w-full gap-2 rounded-full bg-gold-shine shine-sweep text-base font-bold text-brand-900 shadow-card hover:brightness-105">Verify &amp; continue <x-icon name="check" class="size-4" /></button>
    </form>
    <form method="POST" action="{{ $resend }}" class="mt-4 text-center">
        @csrf
        <p class="text-sm text-muted">Didn't get it? Check your spam folder, or <button type="submit" class="font-bold text-brand-800 underline decoration-[#c9a95e] decoration-2 underline-offset-4">send a new code</button>.</p>
    </form>
    <p class="mt-3 text-center text-sm"><a href="{{ route('account.register') }}" class="font-semibold text-brand-700 hover:underline">Use a different email</a></p>
</x-account.auth-card>

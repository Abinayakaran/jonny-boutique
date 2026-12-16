<x-account.auth-card :seo="$seo" title="Create your account" subtitle="Sign up in a minute. We email you a 6-digit code to confirm it's you.">
    <form method="POST" action="{{ route('account.register') }}" class="mt-2 space-y-4" novalidate>
        @csrf
        @foreach ([['name', 'Full name', 'text', 'name'], ['email', 'Email', 'email', 'email'], ['phone', 'Mobile number', 'tel', 'tel-national']] as [$f, $label, $type, $auto])
            <div>
                <label for="{{ $f }}" class="text-sm font-semibold text-ink">{{ $label }}</label>
                <input id="{{ $f }}" name="{{ $f }}" type="{{ $type }}" value="{{ old($f) }}" autocomplete="{{ $auto }}" required @if ($f === 'phone') inputmode="numeric" maxlength="10" placeholder="10-digit mobile" @endif class="mt-1.5 h-12 w-full rounded-xl border-2 border-brand-200 bg-white px-4 text-[15px] text-ink focus:border-brand-800 focus:outline-none aria-[invalid=true]:border-[#dc2626]" @error($f) aria-invalid="true" aria-describedby="{{ $f }}-error" @enderror>
                @error($f)<p id="{{ $f }}-error" class="mt-1 text-sm font-semibold text-[#b91c1c]">{{ $message }}</p>@enderror
            </div>
        @endforeach
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="password" class="text-sm font-semibold text-ink">Password</label>
                <input id="password" name="password" type="password" autocomplete="new-password" required class="mt-1.5 h-12 w-full rounded-xl border-2 border-brand-200 bg-white px-4 text-[15px] text-ink focus:border-brand-800 focus:outline-none aria-[invalid=true]:border-[#dc2626]" aria-describedby="pw-help @error('password') password-error @enderror" @error('password') aria-invalid="true" @enderror>
            </div>
            <div>
                <label for="password_confirmation" class="text-sm font-semibold text-ink">Confirm password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required class="mt-1.5 h-12 w-full rounded-xl border-2 border-brand-200 bg-white px-4 text-[15px] text-ink focus:border-brand-800 focus:outline-none aria-[invalid=true]:border-[#dc2626]">
            </div>
        </div>
        <p id="pw-help" class="-mt-2 text-xs text-muted">At least 8 characters, with letters and numbers.</p>
        @error('password')<p id="password-error" class="text-sm font-semibold text-[#b91c1c]">{{ $message }}</p>@enderror
        <button type="submit" class="btn min-h-13 w-full gap-2 rounded-full bg-gold-shine shine-sweep text-base font-bold text-brand-900 shadow-card hover:brightness-105">Create account &amp; send code <x-icon name="arrow-right" class="size-4" /></button>
    </form>
    <p class="mt-6 border-t border-line pt-5 text-center text-[15px] text-ink">Already have an account? <a href="{{ route('account.login') }}" class="font-bold text-brand-800 underline decoration-[#c9a95e] decoration-2 underline-offset-4">Log in</a></p>
</x-account.auth-card>

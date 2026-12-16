<x-account.auth-card :seo="$seo" title="Forgot password?" subtitle="No problem. We'll email you a code to set a new one.">
    <form method="POST" action="{{ route('account.forgot') }}" class="mt-2 space-y-4" novalidate>
        @csrf
        <div>
            <label for="email" class="text-sm font-semibold text-ink">Your account email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required class="mt-1.5 h-12 w-full rounded-xl border-2 border-brand-200 bg-white px-4 text-[15px] text-ink focus:border-brand-800 focus:outline-none aria-[invalid=true]:border-[#dc2626]" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email')<p id="email-error" class="mt-1 text-sm font-semibold text-[#b91c1c]">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="btn min-h-13 w-full gap-2 rounded-full bg-gold-shine shine-sweep text-base font-bold text-brand-900 shadow-card hover:brightness-105">Send code <x-icon name="arrow-right" class="size-4" /></button>
    </form>
    <p class="mt-6 text-center text-sm"><a href="{{ route('account.login') }}" class="font-semibold text-brand-700 hover:underline">Back to log in</a></p>
</x-account.auth-card>

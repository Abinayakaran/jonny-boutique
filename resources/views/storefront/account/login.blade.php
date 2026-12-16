<x-account.auth-card :seo="$seo" title="Log in" subtitle="Log in to add to cart, buy and track your orders.">
    <form method="POST" action="{{ route('account.login') }}" class="mt-2 space-y-4" novalidate>
        @csrf
        @if (session('url.intended') && ! $errors->any())
            <p class="rounded-xl bg-[#f5f0e6] px-4 py-3 text-sm font-semibold text-brand-900">Please log in or create an account to add to cart and buy.</p>
        @endif
        <div>
            <label for="email" class="text-sm font-semibold text-ink">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required class="mt-1.5 h-12 w-full rounded-xl border-2 border-brand-200 bg-white px-4 text-[15px] text-ink focus:border-brand-800 focus:outline-none aria-[invalid=true]:border-[#dc2626]" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email')<p id="email-error" class="mt-1 text-sm font-semibold text-[#b91c1c]">{{ $message }}</p>@enderror
        </div>
        <div>
            <div class="flex items-center justify-between"><label for="password" class="text-sm font-semibold text-ink">Password</label><a href="{{ route('account.forgot') }}" class="text-sm font-semibold text-brand-700 hover:underline">Forgot password?</a></div>
            <input id="password" name="password" type="password" autocomplete="current-password" required class="mt-1.5 h-12 w-full rounded-xl border-2 border-brand-200 bg-white px-4 text-[15px] text-ink focus:border-brand-800 focus:outline-none aria-[invalid=true]:border-[#dc2626]">
        </div>
        <label class="flex items-center gap-2 text-sm text-ink"><input type="checkbox" name="remember" value="1" class="size-4 accent-brand-800"> Keep me logged in on this device</label>
        <button type="submit" class="btn min-h-13 w-full gap-2 rounded-full bg-gold-shine shine-sweep text-base font-bold text-brand-900 shadow-card hover:brightness-105">Log in <x-icon name="arrow-right" class="size-4" /></button>
    </form>
    <p class="mt-6 border-t border-line pt-5 text-center text-[15px] text-ink">New here? <a href="{{ route('account.register') }}" class="font-bold text-brand-800 underline decoration-[#c9a95e] decoration-2 underline-offset-4">Create an account</a></p>
</x-account.auth-card>

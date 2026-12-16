<x-account.shell :seo="$seo" :customer="$customer" active="profile">
    <section class="rounded-2xl bg-white p-5 shadow-card ring-1 ring-line sm:p-7" aria-labelledby="h-profile">
        <h1 id="h-profile" class="text-xl font-bold">Profile information</h1>
        <form method="POST" action="{{ route('account.update') }}" class="mt-5 grid gap-4 sm:grid-cols-2" novalidate>
            @csrf @method('PUT')
            <div>
                <label for="name" class="text-sm font-semibold text-ink">Full name</label>
                <input id="name" name="name" value="{{ old('name', $customer->name) }}" autocomplete="name" required class="mt-1.5 h-12 w-full rounded-xl border-2 border-brand-200 bg-white px-4 text-[15px] text-ink focus:border-brand-800 focus:outline-none disabled:bg-sand disabled:text-muted" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                @error('name')<p id="name-error" class="mt-1 text-sm font-semibold text-[#b91c1c]">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="phone" class="text-sm font-semibold text-ink">Mobile number</label>
                <input id="phone" name="phone" type="tel" inputmode="numeric" maxlength="10" value="{{ old('phone', $customer->phone) }}" autocomplete="tel-national" required class="mt-1.5 h-12 w-full rounded-xl border-2 border-brand-200 bg-white px-4 text-[15px] text-ink focus:border-brand-800 focus:outline-none disabled:bg-sand disabled:text-muted" @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
                @error('phone')<p id="phone-error" class="mt-1 text-sm font-semibold text-[#b91c1c]">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-2">
                <label for="email" class="text-sm font-semibold text-ink">Email <span class="ml-1 rounded-full bg-[#dcfce7] px-2 py-0.5 text-xs font-bold text-[#15803d]">Verified</span></label>
                <input id="email" value="{{ $customer->email }}" disabled class="mt-1.5 h-12 w-full rounded-xl border-2 border-brand-200 bg-white px-4 text-[15px] text-ink focus:border-brand-800 focus:outline-none disabled:bg-sand disabled:text-muted">
            </div>
            <div class="sm:col-span-2"><button type="submit" class="btn min-h-12 rounded-full bg-brand-800 px-8 font-semibold text-white shadow-[0_0_0_1.5px_var(--color-gold-light)] hover:bg-brand-900">Save</button></div>
        </form>
    </section>

    <section class="rounded-2xl bg-white p-5 shadow-card ring-1 ring-line sm:p-7" aria-labelledby="h-password">
        <h2 id="h-password" class="text-xl font-bold">Change password</h2>
        <form method="POST" action="{{ route('account.password') }}" class="mt-5 grid gap-4 sm:grid-cols-3" novalidate>
            @csrf @method('PUT')
            <div>
                <label for="current_password" class="text-sm font-semibold text-ink">Current password</label>
                <input id="current_password" name="current_password" type="password" autocomplete="current-password" required class="mt-1.5 h-12 w-full rounded-xl border-2 border-brand-200 bg-white px-4 text-[15px] text-ink focus:border-brand-800 focus:outline-none disabled:bg-sand disabled:text-muted" @error('current_password') aria-invalid="true" aria-describedby="cp-error" @enderror>
                @error('current_password')<p id="cp-error" class="mt-1 text-sm font-semibold text-[#b91c1c]">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password" class="text-sm font-semibold text-ink">New password</label>
                <input id="password" name="password" type="password" autocomplete="new-password" required class="mt-1.5 h-12 w-full rounded-xl border-2 border-brand-200 bg-white px-4 text-[15px] text-ink focus:border-brand-800 focus:outline-none disabled:bg-sand disabled:text-muted" @error('password') aria-invalid="true" aria-describedby="np-error" @enderror>
                @error('password')<p id="np-error" class="mt-1 text-sm font-semibold text-[#b91c1c]">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password_confirmation" class="text-sm font-semibold text-ink">Confirm new password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required class="mt-1.5 h-12 w-full rounded-xl border-2 border-brand-200 bg-white px-4 text-[15px] text-ink focus:border-brand-800 focus:outline-none disabled:bg-sand disabled:text-muted">
            </div>
            <div class="sm:col-span-3"><button type="submit" class="btn min-h-12 rounded-full border-2 border-brand-800 px-8 font-semibold text-brand-900 hover:bg-brand-800 hover:text-white">Change password</button></div>
        </form>
    </section>
</x-account.shell>

@php
    $input = 'mt-1.5 h-12 w-full rounded-xl border border-line bg-white px-4 text-[15px] text-ink placeholder:text-muted/70 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/30 aria-[invalid=true]:border-deal';
@endphp
<section id="contact-form" class="card mt-6 scroll-mt-28 p-6 sm:p-10" aria-labelledby="h-contact-form">
    <h2 id="h-contact-form" class="flex items-center gap-2.5 text-2xl font-bold tracking-tight">
        <span class="grid size-9 place-items-center rounded-full bg-gradient-to-br from-brand-700 to-coral text-white"><x-icon name="mail" class="size-4" /></span>
        Send us a message
    </h2>
    <p class="mt-1 text-sm text-muted">Questions about sizes, orders or returns? Write to us and we'll reply by email.</p>

    @if (session('contact_sent'))
        <p class="mt-5 rounded-2xl bg-[#dcfce7] px-4 py-3 text-sm font-semibold text-[#15803d]" role="status">Thank you! Your message has been sent. We'll get back to you soon.</p>
    @endif
    @error('contact')<p class="mt-5 rounded-2xl bg-[#fee2e2] px-4 py-3 text-sm font-semibold text-[#b91c1c]" role="alert">{{ $message }}</p>@enderror

    <form method="POST" action="{{ route('contact.send') }}" class="mt-5 space-y-4" novalidate>
        @csrf
        {{-- Honeypot for bots: hidden from people and screen readers. --}}
        <div class="hidden" aria-hidden="true">
            <label for="cf-website">Website</label>
            <input id="cf-website" name="website" type="text" tabindex="-1" autocomplete="off">
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="cf-name" class="text-sm font-semibold">Your name</label>
                <input id="cf-name" name="name" value="{{ old('name') }}" required maxlength="120" autocomplete="name" class="{{ $input }}" @error('name') aria-invalid="true" aria-describedby="cf-e-name" @enderror>
                @error('name')<p id="cf-e-name" class="mt-1 text-sm text-deal">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="cf-email" class="text-sm font-semibold">Email</label>
                <input id="cf-email" type="email" name="email" value="{{ old('email') }}" required maxlength="160" autocomplete="email" class="{{ $input }}" @error('email') aria-invalid="true" aria-describedby="cf-e-email" @enderror>
                @error('email')<p id="cf-e-email" class="mt-1 text-sm text-deal">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="cf-phone" class="text-sm font-semibold">Phone <span class="font-normal text-muted">(optional)</span></label>
                <input id="cf-phone" type="tel" name="phone" value="{{ old('phone') }}" maxlength="20" inputmode="tel" autocomplete="tel" class="{{ $input }}" @error('phone') aria-invalid="true" aria-describedby="cf-e-phone" @enderror>
                @error('phone')<p id="cf-e-phone" class="mt-1 text-sm text-deal">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="cf-subject" class="text-sm font-semibold">Subject <span class="font-normal text-muted">(optional)</span></label>
                <input id="cf-subject" name="subject" value="{{ old('subject') }}" maxlength="150" class="{{ $input }}" @error('subject') aria-invalid="true" aria-describedby="cf-e-subject" @enderror>
                @error('subject')<p id="cf-e-subject" class="mt-1 text-sm text-deal">{{ $message }}</p>@enderror
            </div>
        </div>
        <div>
            <label for="cf-message" class="text-sm font-semibold">Message</label>
            <textarea id="cf-message" name="message" rows="5" required minlength="10" maxlength="3000" class="{{ str_replace('h-12 ', '', $input) }} py-3" @error('message') aria-invalid="true" aria-describedby="cf-e-message" @enderror>{{ old('message') }}</textarea>
            @error('message')<p id="cf-e-message" class="mt-1 text-sm text-deal">{{ $message }}</p>@enderror
        </div>

        <button type="submit" class="btn-primary min-h-12 gap-2">
            <x-icon name="mail" class="size-4" /> Send message
        </button>
    </form>
</section>

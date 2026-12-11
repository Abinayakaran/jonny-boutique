<x-layouts.admin-auth title="Two-factor check" intro="Enter the 6-digit code from your authenticator app.">
    <div x-data="toggle">
        <form method="POST" action="{{ route('two-factor.login') }}" class="space-y-4" x-show="!open">
            @csrf
            <x-admin.field name="code" label="Authentication code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]*" maxlength="6" autofocus class="[&_input]:text-center [&_input]:text-lg [&_input]:tracking-[0.5em]" />
            <button type="submit" class="btn-primary w-full">Verify</button>
        </form>
        <form method="POST" action="{{ route('two-factor.login') }}" class="space-y-4" x-show="open" x-cloak>
            @csrf
            <x-admin.field name="recovery_code" label="Recovery code" autocomplete="one-time-code" help="Each recovery code can be used once." />
            <button type="submit" class="btn-primary w-full">Use recovery code</button>
        </form>
        <button type="button" class="mt-4 w-full text-center text-sm font-semibold text-brand-700 hover:underline" @click="toggle">
            <span x-show="!open">Lost your device? Use a recovery code</span>
            <span x-show="open" x-cloak>Use an authenticator code instead</span>
        </button>
    </div>
</x-layouts.admin-auth>

<x-layouts.admin-auth title="Reset password" intro="Enter your admin email and we'll send a reset link if the account exists.">
    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <x-admin.field name="email" type="email" label="Email" required autocomplete="username" autofocus />
        <button type="submit" class="btn-primary w-full">Email reset link</button>
        <a href="{{ route('login') }}" class="block text-center text-sm font-semibold text-brand-700 hover:underline">Back to sign in</a>
    </form>
</x-layouts.admin-auth>

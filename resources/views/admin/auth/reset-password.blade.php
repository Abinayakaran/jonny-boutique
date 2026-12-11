<x-layouts.admin-auth title="Choose a new password" intro="Use at least 12 characters with upper and lower case letters and a number.">
    <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-admin.field name="email" type="email" label="Email" :value="$request->query('email')" required autocomplete="username" />
        <x-admin.field name="password" type="password" label="New password" required autocomplete="new-password" />
        <x-admin.field name="password_confirmation" type="password" label="Confirm new password" required autocomplete="new-password" />
        <button type="submit" class="btn-primary w-full">Reset password</button>
    </form>
</x-layouts.admin-auth>

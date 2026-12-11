<x-layouts.admin-auth title="Confirm password" intro="This is a sensitive action. Please confirm your password to continue.">
    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
        @csrf
        <x-admin.field name="password" type="password" label="Password" required autocomplete="current-password" autofocus />
        <button type="submit" class="btn-primary w-full">Confirm</button>
    </form>
</x-layouts.admin-auth>

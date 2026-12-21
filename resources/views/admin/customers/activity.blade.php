@php
    $events = $events->mapWithKeys(fn ($e) => [$e => \App\Models\CustomerActivity::EVENTS[$e][0] ?? $e]);
@endphp
<x-layouts.admin title="Customer activity" heading="Customer activity" subheading="What shoppers did on your website, newest first: sign-ups, logins, orders, payments and reviews.">
    <x-slot:breadcrumb><a href="{{ route('admin.customers.index') }}" class="hover:text-brand-700">Customers</a> / Activity</x-slot:breadcrumb>

    <form method="GET" class="mb-5 flex flex-wrap items-center gap-2 rounded-2xl bg-[linear-gradient(120deg,#f3f5fb,#fff4ea_50%,#eef1fa)] p-3 ring-1 ring-brand-100">
        <label for="f-event" class="text-sm font-semibold text-ink">Show</label>
        <select id="f-event" name="event" class="admin-input w-auto bg-white">
            <option value="">Everything</option>
            @foreach ($events as $key => $label)<option value="{{ $key }}" @selected($event === $key)>{{ $label }}</option>@endforeach
        </select>
        <button class="btn-primary h-10 min-h-10 px-5 text-sm">Apply</button>
    </form>

    <section class="admin-card overflow-hidden">
        @if ($activities->isEmpty())
            <x-admin.empty icon="clock" title="No customer activity yet" text="Sign-ups, logins, orders and reviews from shoppers appear here." />
        @else
            <ul class="relative px-5 before:absolute before:bottom-4 before:left-[37px] before:top-4 before:w-px before:bg-line" role="list">
                @foreach ($activities as $a)
                    @include('admin.customers.partials.activity-row', ['a' => $a, 'showCustomer' => true])
                @endforeach
            </ul>
        @endif
    </section>
    <div class="mt-4">{{ $activities->links('admin.partials.pagination') }}</div>
</x-layouts.admin>

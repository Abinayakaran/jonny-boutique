<x-layouts.admin title="Newsletter" heading="Newsletter subscribers" subheading="People who joined the list from the store's newsletter form. Export them to send mail from your email tool.">
    <x-slot:actions>
        @if ($activeCount > 0)
            <a href="{{ route('admin.subscribers.export') }}" class="btn-primary btn-sm"><x-icon name="download" class="size-4" /> Export CSV ({{ number_format($activeCount) }})</a>
        @endif
    </x-slot:actions>

    <form method="get" class="mb-4 flex max-w-md gap-2" role="search">
        <label for="sub-q" class="sr-only">Search by email</label>
        <input id="sub-q" name="q" value="{{ $q }}" type="search" placeholder="Search by email" class="admin-input">
        <button class="btn-ghost btn-sm">Search</button>
    </form>

    <div class="admin-card overflow-x-auto">
        @if ($subscribers->isEmpty())
            <x-admin.empty icon="mail" title="{{ $q !== '' ? 'No subscriber matches that search' : 'No subscribers yet' }}" />
        @else
            <table class="admin-table">
                <thead><tr><th>Email</th><th>Signed up from</th><th>Status</th><th>Joined</th><th><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                    @foreach ($subscribers as $s)
                        <tr>
                            <td class="font-semibold">{{ $s->email }}</td>
                            <td class="text-muted">{{ ucfirst($s->source ?? 'footer') }}</td>
                            <td><span @class(['badge-green' => ! $s->unsubscribed_at, 'badge-grey' => $s->unsubscribed_at])>{{ $s->unsubscribed_at ? 'Removed' : 'Subscribed' }}</span></td>
                            <td class="text-muted">{{ $s->created_at->format('j M Y') }}</td>
                            <td class="text-right">
                                @unless ($s->unsubscribed_at)
                                    <form method="post" action="{{ route('admin.subscribers.destroy', $s) }}" x-data="confirmSubmit" data-message="Remove {{ $s->email }} from the newsletter list?" @submit="check">
                                        @csrf @method('DELETE')
                                        <button class="rounded-md p-1.5 text-muted hover:bg-sand hover:text-deal" aria-label="Remove {{ $s->email }}"><x-icon name="trash" class="inline size-4" /></button>
                                    </form>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
    <div class="mt-4">{{ $subscribers->links('admin.partials.pagination') }}</div>
</x-layouts.admin>

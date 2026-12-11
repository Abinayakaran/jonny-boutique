@php
    $eventLabels = ['created' => 'Created', 'updated' => 'Updated', 'deleted' => 'Deleted', 'login' => 'Signed in', 'logout' => 'Signed out', 'login_failed' => 'Failed sign-in', 'password_reset' => 'Password reset', 'two_factor_reset' => '2FA reset'];
    $label = fn ($e) => $eventLabels[$e] ?? Str::headline($e);
@endphp
<x-layouts.admin title="Activity log" heading="Activity log" subheading="Who changed what, and when. Entries can't be edited or deleted from the admin.">
    <form method="GET" class="mb-4 flex flex-wrap gap-2" x-data="autoSubmit">
        <label class="sr-only" for="a-user">User</label>
        <select id="a-user" name="user" class="admin-input w-auto" @change="submit">
            <option value="">All people</option>
            @foreach ($users as $u)<option value="{{ $u->id }}" @selected(($filters['user'] ?? null) == $u->id)>{{ $u->name }}</option>@endforeach
        </select>
        <label class="sr-only" for="a-event">Event</label>
        <select id="a-event" name="event" class="admin-input w-auto" @change="submit">
            <option value="">All events</option>
            @foreach ($events as $e)<option value="{{ $e }}" @selected(($filters['event'] ?? null) === $e)>{{ $label($e) }}</option>@endforeach
        </select>
        <label class="sr-only" for="a-type">Type</label>
        <select id="a-type" name="type" class="admin-input w-auto" @change="submit">
            <option value="">All types</option>
            @foreach (['Product', 'Category', 'MarketplaceListing', 'ProductImage', 'Page', 'Banner', 'Setting', 'User'] as $t)<option value="{{ $t }}" @selected(($filters['type'] ?? null) === $t)>{{ Str::headline($t) }}</option>@endforeach
        </select>
        <noscript><button class="btn-ghost h-10 min-h-10">Filter</button></noscript>
        @if (array_filter($filters))<a href="{{ route('admin.activity') }}" class="self-center text-sm font-semibold text-brand-700 hover:underline">Clear</a>@endif
    </form>

    <div class="admin-card overflow-x-auto">
        @if ($logs->isEmpty())
            <x-admin.empty icon="clock" title="No activity found" />
        @else
            <table class="admin-table">
                <thead><tr><th>When</th><th>Who</th><th>Event</th><th>Item</th><th>Details</th><th>IP</th></tr></thead>
                <tbody>
                    @foreach ($logs as $log)
                        <tr class="align-top">
                            <td class="whitespace-nowrap text-xs"><time datetime="{{ $log->created_at->toIso8601String() }}" title="{{ $log->created_at->format('j M Y, H:i:s') }}">{{ $log->created_at->format('j M, H:i') }}</time></td>
                            <td class="whitespace-nowrap">{{ $log->user?->name ?? 'System / guest' }}</td>
                            <td><span @class(['badge-green' => $log->event === 'created', 'badge-amber' => in_array($log->event, ['updated', 'password_reset', 'two_factor_reset']), 'badge-red' => in_array($log->event, ['deleted', 'login_failed']) || str_contains($log->event, 'trash'), 'badge-grey' => ! in_array($log->event, ['created', 'updated', 'deleted', 'login_failed', 'password_reset', 'two_factor_reset']) && ! str_contains($log->event, 'trash')])>{{ $label($log->event) }}</span></td>
                            <td class="min-w-40"><span class="text-xs text-muted">{{ $log->subjectName() }}</span><br>{{ $log->subject_label }}</td>
                            <td class="max-w-md text-xs">
                                @if (is_array($log->changes) && $log->changes)
                                    <details>
                                        <summary class="cursor-pointer text-brand-700">{{ count($log->changes) }} {{ Str::plural('field', count($log->changes)) }}</summary>
                                        <dl class="mt-2 space-y-1.5">
                                            @foreach ($log->changes as $field => $change)
                                                <div>
                                                    <dt class="font-semibold">{{ Str::headline($field) }}</dt>
                                                    <dd class="break-words text-muted">
                                                        @if (is_array($change) && array_key_exists('from', $change))
                                                            <del class="text-deal/80">{{ is_scalar($change['from']) || $change['from'] === null ? Str::limit((string) ($change['from'] ?? '∅'), 120) : json_encode($change['from']) }}</del>
                                                            → <ins class="text-brand-700 no-underline">{{ is_scalar($change['to']) || $change['to'] === null ? Str::limit((string) ($change['to'] ?? '∅'), 120) : json_encode($change['to']) }}</ins>
                                                        @else
                                                            {{ Str::limit(is_scalar($change) ? (string) $change : json_encode($change), 160) }}
                                                        @endif
                                                    </dd>
                                                </div>
                                            @endforeach
                                        </dl>
                                    </details>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-xs text-muted">{{ $log->ip }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
    <div class="mt-4">{{ $logs->links('admin.partials.pagination') }}</div>
</x-layouts.admin>

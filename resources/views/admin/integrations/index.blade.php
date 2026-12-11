@php
    $statusBadge = ['connected' => 'badge-green', 'manual' => 'badge-grey', 'not_connected' => 'badge-grey', 'error' => 'badge-red', 'expired' => 'badge-amber'];
    $guides = [
        'amazon' => ['Register as an SP-API developer in Seller Central (Apps & Services › Develop Apps) and create a private app with the “Product Listing” role.', 'Self-authorise the app to get a refresh token.', 'Paste the IDs below. We validate the account and the amazon.in marketplace before saving the status.'],
        'flipkart' => ['Open the Flipkart Seller API portal and create a self-access application.', 'Copy the application ID and secret.', 'Add your Flipkart seller SKU to each product so prices and stock can be matched.'],
        'meesho' => ['Meesho has no public seller API. Approved partner access must be requested from Meesho directly.', 'Until then, keep prices current on each product, or export your catalogue from the supplier panel and import the CSV.'],
    ];
@endphp
<x-layouts.admin title="Marketplace connections" heading="Marketplace connections" subheading="Connect your own seller accounts to keep comparison prices and stock fresh automatically. You never share marketplace passwords — only app credentials you can revoke.">
    <div class="grid gap-6 xl:grid-cols-3">
        @foreach ($cards as $card)
            @php [$m, $c, $connector] = [$card['marketplace'], $card['connection'], $card['connector']]; @endphp
            <section class="admin-card flex flex-col" aria-labelledby="mp-{{ $m->value }}">
                <div class="admin-card-head">
                    <h2 id="mp-{{ $m->value }}"><x-admin.marketplace-badge :marketplace="$m" class="text-base" /></h2>
                    <span class="{{ $statusBadge[$c->status] ?? 'badge-grey' }}">{{ \App\Models\MarketplaceConnection::STATUSES[$c->status] ?? $c->status }}</span>
                </div>
                <div class="flex-1 space-y-4 p-5 text-sm">
                    <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1.5">
                        <dt class="text-muted">Method</dt><dd>{{ $connector->hasApi() ? ($m->value === 'amazon' ? 'Selling Partner API' : 'Seller API') : 'Manual / CSV' }}</dd>
                        @if ($c->account_id)<dt class="text-muted">Account</dt><dd class="font-mono text-xs">{{ $c->account_id }}</dd>@endif
                        @if ($c->scopes)<dt class="text-muted">Permissions</dt><dd>{{ implode(', ', $c->scopes) }}</dd>@endif
                        <dt class="text-muted">Last test</dt><dd>{{ $c->last_tested_at?->diffForHumans() ?? 'Never' }}</dd>
                        <dt class="text-muted">Last sync</dt><dd>{{ $c->last_synced_at?->diffForHumans() ?? 'Never' }}</dd>
                        <dt class="text-muted">Mapped SKUs</dt><dd>{{ $card['mapped'] }} of {{ $card['listings'] }} links have a seller SKU</dd>
                    </dl>

                    @if ($c->last_error)
                        <p class="rounded-lg bg-red-50 px-3 py-2 text-xs text-deal" role="alert"><x-icon name="alert" class="mr-1 inline size-3.5" />{{ $c->last_error }}</p>
                    @endif

                    <details @if (! $c->hasCredentials() && $connector->hasApi()) open @endif class="rounded-lg bg-sand/50 px-3 py-2">
                        <summary class="cursor-pointer font-semibold">How to connect</summary>
                        <ol class="mt-2 list-decimal space-y-1 pl-5 text-xs text-muted">@foreach ($guides[$m->value] as $step)<li>{{ $step }}</li>@endforeach</ol>
                    </details>

                    @if ($connector->hasApi())
                        <form method="POST" action="{{ route('admin.integrations.save', $m->value) }}" class="space-y-3" autocomplete="off" novalidate>
                            @csrf @method('PUT')
                            @foreach ($connector->credentialFields() as $key => [$label, $secret, $help])
                                @php $stored = $c->credential($key); @endphp
                                <div>
                                    <label for="cred-{{ $m->value }}-{{ $key }}" class="admin-label text-xs">{{ $label }}</label>
                                    <input id="cred-{{ $m->value }}-{{ $key }}" name="credentials[{{ $key }}]" type="{{ $secret ? 'password' : 'text' }}"
                                           value="{{ $secret ? '' : old("credentials.{$key}", $stored) }}"
                                           placeholder="{{ $secret && $stored ? '•••••••• saved — leave blank to keep' : '' }}"
                                           class="admin-input font-mono text-xs" autocomplete="off" spellcheck="false">
                                    <p class="admin-help">{{ $help }}</p>
                                    @error("credentials.{$key}")<p class="admin-error">{{ $message }}</p>@enderror
                                </div>
                            @endforeach
                            <button class="btn-primary btn-sm w-full">{{ $c->hasCredentials() ? 'Update & re-test' : 'Save & connect' }}</button>
                        </form>
                    @endif
                </div>

                <div class="flex flex-wrap gap-2 border-t border-line p-4">
                    @if ($connector->hasApi() && $c->hasCredentials())
                        <form method="POST" action="{{ route('admin.integrations.test', $m->value) }}">@csrf<button class="btn-ghost btn-sm">Test</button></form>
                    @endif
                    @if ($c->isConnected())
                        <form method="POST" action="{{ route('admin.integrations.sync', $m->value) }}">@csrf<button class="btn-ghost btn-sm"><x-icon name="trend-up" class="size-4" /> Sync prices now</button></form>
                    @endif
                    @if ($c->isConnected() && $connector->canImportListings())
                        <form method="POST" action="{{ route('admin.integrations.fetch', $m->value) }}" class="flex gap-1">
                            @csrf
                            <select name="category" class="admin-input h-8 w-36 text-xs" aria-label="Category for new products">
                                <option value="">Category for new…</option>
                                @foreach ($categories as $cat)<option value="{{ $cat->id }}">{{ $cat->name }}</option>@endforeach
                            </select>
                            <button class="btn-ghost btn-sm">Fetch listings</button>
                        </form>
                    @endif
                    @if ($c->status !== 'manual')
                        <form method="POST" action="{{ route('admin.integrations.manual', $m->value) }}">@csrf<button class="btn-ghost btn-sm">Use manual mode</button></form>
                    @endif
                    @if ($c->hasCredentials())
                        <form method="POST" action="{{ route('admin.integrations.disconnect', $m->value) }}" x-data="confirmSubmit" data-message="Disconnect {{ $m->label() }} and delete the stored credentials?" @submit="check" class="ml-auto">
                            @csrf @method('DELETE')<button class="btn-ghost btn-sm text-deal">Disconnect</button>
                        </form>
                    @endif
                </div>
            </section>
        @endforeach
    </div>

    <section class="admin-card mt-6">
        <div class="admin-card-head"><h2 class="font-semibold">Sync log</h2><span class="text-xs text-muted">Automatic sync runs daily at 6:30 am IST when the scheduler is running</span></div>
        @if ($runs->isEmpty())
            <x-admin.empty icon="clock" title="No syncs yet" />
        @else
            <div class="overflow-x-auto">
                <table class="admin-table">
                    <thead><tr><th>When</th><th>Marketplace</th><th>Type</th><th>Result</th><th class="text-right">Checked</th><th class="text-right">Updated</th><th class="text-right">Not found</th><th>Details</th></tr></thead>
                    <tbody>
                        @foreach ($runs as $run)
                            <tr class="align-top">
                                <td class="whitespace-nowrap text-xs">{{ $run->started_at->format('j M, H:i') }}<br><span class="text-muted">{{ $run->trigger === 'schedule' ? 'Scheduled' : ($run->user?->name ?? 'Manual') }}</span></td>
                                <td><x-admin.marketplace-badge :marketplace="$run->marketplace" /></td>
                                <td>{{ ['test' => 'Connection test', 'prices' => 'Price & stock', 'listings' => 'Listing fetch'][$run->type] ?? $run->type }}</td>
                                <td><span @class(['badge-green' => $run->status === 'success', 'badge-amber' => in_array($run->status, ['partial', 'running']), 'badge-red' => $run->status === 'failed'])>{{ ucfirst($run->status) }}</span></td>
                                <td class="text-right tabular-nums">{{ $run->checked }}</td>
                                <td class="text-right tabular-nums">{{ $run->updated }}</td>
                                <td class="text-right tabular-nums">{{ $run->failed }}</td>
                                <td class="max-w-md text-xs">
                                    @if ($run->error)<p class="text-deal">{{ $run->error }}</p>@endif
                                    @if ($run->details)
                                        <details><summary class="cursor-pointer text-brand-700">{{ count($run->details) }} {{ Str::plural('entry', count($run->details)) }}</summary>
                                            <ul class="mt-1 space-y-0.5">@foreach ($run->details as $d)<li><span class="font-mono">{{ $d['sku'] }}</span> — {{ $d['message'] }}</li>@endforeach</ul>
                                        </details>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-layouts.admin>

{{-- One customer activity in a timeline. $a = CustomerActivity; $showCustomer = also name the shopper. --}}
@php
    $showCustomer ??= false;
    $device = $a->device();
@endphp
<li class="relative flex gap-3 py-3.5">
    <span class="relative z-10 grid size-9 shrink-0 place-items-center rounded-full ring-4 ring-white {{ $a->classes() }}"><x-icon :name="$a->icon()" class="size-4" /></span>
    <div class="min-w-0 flex-1">
        <p class="text-sm text-ink">
            @if ($showCustomer)
                @if ($a->customer)
                    <a href="{{ route('admin.customers.show', $a->customer) }}" class="font-semibold text-brand-800 hover:underline">{{ $a->customer->name }}</a>
                @else
                    <span class="font-semibold">Deleted customer</span>
                @endif
                <span class="text-muted">·</span>
            @endif
            {{ $a->description }}
            @if ($a->orderId())
                <a href="{{ route('admin.orders.show', $a->orderId()) }}" class="ml-1 whitespace-nowrap text-xs font-semibold text-brand-700 hover:underline">Open order →</a>
            @endif
        </p>
        @if ($a->event === 'profile_updated' && is_array($a->meta))
            <p class="mt-1 text-xs text-muted">
                @foreach ($a->meta as $field => [$from, $to])
                    <span class="mr-2">{{ ucfirst($field) }}: <s>{{ $from ?: '—' }}</s> → <strong class="text-ink">{{ $to ?: '—' }}</strong></span>
                @endforeach
            </p>
        @endif
        <p class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-muted">
            <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $a->classes() }}">{{ $a->label() }}</span>
            <time datetime="{{ $a->created_at->toIso8601String() }}" title="{{ $a->created_at->timezone('Asia/Kolkata')->format('j M Y, g:i:s a') }}">{{ $a->created_at->timezone('Asia/Kolkata')->format('j M Y, g:i a') }} · {{ $a->created_at->diffForHumans() }}</time>
            @if ($device)<span>· {{ $device }}</span>@endif
            @if ($a->ip)<span class="font-mono">· {{ $a->ip }}</span>@endif
        </p>
    </div>
</li>

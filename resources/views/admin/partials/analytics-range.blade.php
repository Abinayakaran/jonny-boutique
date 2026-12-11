{{-- Date range + granularity picker shared by analytics pages. Expects $report, $preset, $action. --}}
<form method="GET" action="{{ $action }}" x-data="rangeForm" data-preset="{{ $preset }}" class="flex flex-wrap items-end gap-3 rounded-2xl bg-[linear-gradient(120deg,#fff0f5,#fff4ea_50%,#f6eeff)] p-4 ring-1 ring-brand-100">
    <div>
        <label for="r-preset" class="admin-label text-xs">Period</label>
        <select id="r-preset" name="preset" x-model="preset" class="admin-input w-44 bg-white">
            @foreach (\App\Services\Analytics\AnalyticsReport::PRESETS as $key => $label)
                <option value="{{ $key }}" @selected($preset === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div x-show="custom" x-cloak>
        <label for="r-from" class="admin-label text-xs">From</label>
        <input id="r-from" type="date" name="from" value="{{ request('from', $report->from->toDateString()) }}" max="{{ now()->toDateString() }}" class="admin-input w-40">
    </div>
    <div x-show="custom" x-cloak>
        <label for="r-to" class="admin-label text-xs">To</label>
        <input id="r-to" type="date" name="to" value="{{ request('to', $report->to->toDateString()) }}" max="{{ now()->toDateString() }}" class="admin-input w-40">
    </div>
    <fieldset>
        <legend class="admin-label text-xs">Group by</legend>
        <div class="inline-flex h-10 rounded-full border border-line bg-white p-0.5">
            @foreach (\App\Services\Analytics\AnalyticsReport::GRANULARITIES as $key => $label)
                <label class="cursor-pointer">
                    <input type="radio" name="granularity" value="{{ $key }}" class="peer sr-only" @checked($report->granularity === $key)>
                    <span class="flex h-full items-center rounded-full px-4 text-sm text-muted transition peer-checked:bg-gradient-to-r peer-checked:from-brand-700 peer-checked:to-coral peer-checked:font-semibold peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500">{{ $label }}</span>
                </label>
            @endforeach
        </div>
    </fieldset>
    <button type="submit" class="btn h-10 min-h-10 rounded-full bg-gradient-to-r from-brand-700 via-brand-500 to-coral px-6 font-semibold text-white shadow-card hover:brightness-110">Apply</button>
    <p class="ml-auto inline-flex items-center gap-1.5 self-center rounded-full bg-white px-3 py-1.5 text-xs font-medium text-ink shadow-card"><x-icon name="clock" class="size-3.5 text-brand-700" />{{ $report->from->format('j M Y') }} – {{ $report->to->format('j M Y') }} · IST</p>
</form>

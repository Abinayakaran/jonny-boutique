{{-- Smart Fit panel. Measurements are evaluated in the browser only — the form never submits to the server. --}}
<script type="application/json" id="fit-chart">@json($fitChart)</script>
<div x-data="smartFit" data-chart="fit-chart" @open-fit.window="show" @keydown.escape.window="hide">
    <div x-show="open" x-cloak class="fixed inset-0 z-[60] flex items-end justify-center sm:items-center sm:p-4">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-[2px]" x-show="open" x-transition.opacity @click="hide"></div>

        <section role="dialog" aria-modal="true" aria-labelledby="fit-title"
                 class="relative flex max-h-[92vh] w-full flex-col overflow-hidden rounded-t-2xl bg-white shadow-lift sm:max-w-xl sm:rounded-2xl"
                 x-show="open" x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-y-8 opacity-0" x-transition:enter-end="translate-y-0 opacity-100">
            <header class="flex items-start justify-between gap-3 border-b border-line bg-gradient-to-r from-brand-800 via-brand-700 to-gold px-5 py-4 text-white">
                <div>
                    <h2 id="fit-title" class="text-lg font-bold">Find your size</h2>
                    <p class="text-sm text-white/80">{{ $product->name }}@if ($product->colour) · {{ $product->colour }}@endif</p>
                </div>
                <button type="button" class="-mr-2 rounded-full p-2 hover:bg-white/15" @click="hide" aria-label="Close size check"><x-icon name="close" /></button>
            </header>

            <div class="overflow-y-auto overscroll-contain px-5 py-5">
                {{-- ------------------------------------------------ Form --}}
                <form x-show="showForm" @submit.prevent="submit" @input="clear" novalidate autocomplete="off">
                    <div class="grid grid-cols-2 gap-2 rounded-xl bg-sand p-1" role="group" aria-label="Measurement method">
                        <button type="button" data-mode="body" @click="setMode" :aria-pressed="isMode('body')" class="rounded-lg px-3 py-2 text-sm font-semibold transition" :class="isMode('body') ? 'bg-white text-fit shadow-card' : 'text-muted'">My body measurements</button>
                        <button type="button" data-mode="garment" @click="setMode" :aria-pressed="isMode('garment')" class="rounded-lg px-3 py-2 text-sm font-semibold transition" :class="isMode('garment') ? 'bg-white text-fit shadow-card' : 'text-muted'">Compare a garment I own</button>
                    </div>

                    <div class="mt-4 flex flex-wrap items-center justify-between gap-2">
                        <p class="text-sm font-semibold">Unit</p>
                        <div class="inline-flex rounded-full border border-line p-0.5 text-sm" role="group" aria-label="Unit">
                            <button type="button" data-unit="in" @click="setUnit" :aria-pressed="isUnit('in')" class="rounded-full px-3 py-1" :class="isUnit('in') ? 'bg-fit font-semibold text-white' : 'text-muted'">inches</button>
                            <button type="button" data-unit="cm" @click="setUnit" :aria-pressed="isUnit('cm')" class="rounded-full px-3 py-1" :class="isUnit('cm') ? 'bg-fit font-semibold text-white' : 'text-muted'">cm</button>
                        </div>
                    </div>
                    <p class="mt-2 rounded-lg bg-fit/5 px-3 py-2 text-xs leading-5 text-ink" x-text="howTo"></p>

                    <div class="mt-4 grid grid-cols-2 gap-3">
                        @foreach (['bust', 'waist', 'hip', 'shoulder', 'length'] as $i => $m)
                            <div x-show="needs('{{ $m }}')">
                                <label for="fit-{{ $m }}" class="mb-1 block text-xs font-semibold">
                                    <span x-text="labelFor('{{ $m }}')"></span>
                                    <span x-show="required('{{ $m }}')" class="text-deal" aria-hidden="true">*</span>
                                    <span x-show="!required('{{ $m }}')" class="font-normal text-muted">(optional)</span>
                                </label>
                                <div class="relative">
                                    <input id="fit-{{ $m }}" type="text" inputmode="decimal" x-model="{{ $m }}" :placeholder="placeholderFor('{{ $m }}')"
                                           @if ($i === 0) data-autofocus @endif
                                           :aria-invalid="hasError('{{ $m }}')" aria-describedby="fit-{{ $m }}-err"
                                           class="h-11 w-full rounded-lg border border-line bg-white pl-3 pr-10 text-base focus:border-fit focus:outline-none focus:ring-2 focus:ring-fit/20"
                                           :class="hasError('{{ $m }}') ? 'border-deal' : ''">
                                    <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-xs text-muted" x-text="unit"></span>
                                </div>
                                <p id="fit-{{ $m }}-err" class="mt-1 text-xs font-semibold text-deal" x-show="hasError('{{ $m }}')" x-text="errorFor('{{ $m }}')"></p>
                            </div>
                        @endforeach
                    </div>

                    <fieldset class="mt-5">
                        <legend class="mb-2 text-sm font-semibold">Preferred fit</legend>
                        <div class="grid grid-cols-3 gap-2">
                            @foreach (['fitted' => 'Fitted', 'regular' => 'Regular', 'relaxed' => 'Relaxed'] as $value => $label)
                                <label class="cursor-pointer">
                                    <input type="radio" name="fit-pref" value="{{ $value }}" x-model="fit" class="peer sr-only">
                                    <span class="block rounded-lg border border-line py-2 text-center text-sm transition peer-checked:border-fit peer-checked:bg-fit/10 peer-checked:font-semibold peer-checked:text-fit peer-focus-visible:ring-2 peer-focus-visible:ring-fit">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    <div class="mt-4" x-show="needs('length')">
                        <label for="fit-length-pref" class="mb-1 block text-sm font-semibold">Length preference</label>
                        <select id="fit-length-pref" x-model="lengthPref" class="h-11 w-full rounded-lg border border-line bg-white px-3 text-sm">
                            <option value="any">No preference</option>
                            <option value="short">Shorter</option>
                            <option value="medium">Medium</option>
                            <option value="long">Longer</option>
                        </select>
                    </div>

                    <label class="mt-4 flex items-start gap-2 text-xs text-muted">
                        <input type="checkbox" x-model="remember" class="mt-0.5 size-4 accent-[var(--color-fit)]">
                        <span>Remember my measurements on this device (saved only in this browser).</span>
                    </label>

                    <button type="submit" class="btn mt-5 w-full bg-fit text-base text-white shadow-card hover:brightness-110">Find My Recommended Size</button>
                    <p class="mt-2 flex items-center justify-center gap-1.5 text-center text-xs text-muted"><x-icon name="shield" class="size-4" /> Private by default. Measurements stay in your browser.</p>
                </form>

                {{-- ------------------------------------------------ Result --}}
                <div x-show="isOk" x-cloak>
                    <p class="text-xs font-bold uppercase tracking-wider text-fit">Your recommended size</p>
                    <div class="mt-2 flex items-center gap-4">
                        <span class="grid size-20 shrink-0 place-items-center rounded-2xl bg-fit text-3xl font-black text-white" tabindex="-1" data-result-focus x-text="rec.size"></span>
                        <div>
                            <p class="text-lg font-bold" x-text="rec.fitLabel"></p>
                            <p class="text-sm text-muted">Based on this product's <span x-text="rec.basis"></span></p>
                            <p class="mt-1 text-sm font-semibold text-deal" x-show="rec.available === false">Size <span x-text="rec.size"></span> is currently unavailable.</p>
                        </div>
                    </div>

                    <table class="mt-4 w-full text-sm">
                        <caption class="sr-only">How the recommended size compares with your measurements</caption>
                        <tbody class="divide-y divide-line">
                            <template x-for="row in recRows" :key="row.key">
                                <tr>
                                    <th scope="row" class="py-2 pr-2 text-left font-semibold" x-text="row.label"></th>
                                    <td class="py-2 pr-2 text-muted" x-text="row.yours"></td>
                                    <td class="py-2 pr-2" x-text="row.product"></td>
                                    <td class="py-2 text-right font-semibold text-fit" x-text="row.diff"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>

                    <ul class="mt-3 space-y-1 text-xs text-muted">
                        <template x-for="note in notes" :key="note"><li class="flex gap-1.5"><span aria-hidden="true">•</span><span x-text="note"></span></li></template>
                        <li class="flex gap-1.5"><span aria-hidden="true">•</span><span>Check shoulder, length and fabric feel. This is guidance, not a fit guarantee.</span></li>
                    </ul>

                    <button type="button" class="btn mt-5 w-full bg-fit text-base text-white shadow-card hover:brightness-110" @click="choose" x-show="rec.available !== false">
                        Select size <span x-text="rec.size"></span> &amp; compare prices
                    </button>
                    <div class="mt-3 rounded-xl border border-line p-3 text-sm" x-show="hasAlt">
                        <p><span class="font-semibold">Alternative:</span> <span x-text="altText"></span></p>
                        <button type="button" class="mt-2 text-sm font-semibold text-fit underline" @click="chooseAlt">Select this size instead</button>
                    </div>

                    <div class="mt-5 border-t border-line pt-4">
                        <label for="fit-compare" class="text-sm font-semibold">Compare another size</label>
                        <select id="fit-compare" x-model="compare" class="mt-1 h-10 w-full rounded-lg border border-line bg-white px-3 text-sm">
                            <option value="">Choose a size…</option>
                            <template x-for="s in sizes" :key="s"><option :value="s" x-text="s"></option></template>
                        </select>
                        <div x-show="compared" class="mt-2 text-sm">
                            <p x-text="comparedSummary"></p>
                            <ul class="mt-1 text-xs text-muted">
                                <template x-for="row in comparedRows" :key="row.key"><li><span x-text="row.label"></span>: <span x-text="row.product"></span> <span class="font-semibold" x-text="row.diff"></span></li></template>
                            </ul>
                        </div>
                    </div>
                </div>

                <div x-show="isNoMatch" x-cloak role="status">
                    <p class="text-lg font-bold" tabindex="-1">No reliable size match</p>
                    <p class="mt-1 text-sm text-muted" x-text="message"></p>
                    <ul class="mt-3 space-y-1 text-xs text-muted">
                        <template x-for="r in rejectedList" :key="r.key"><li x-text="r.text"></li></template>
                    </ul>
                    @if ($sizeGuide)
                        <a href="{{ route('page.show', $sizeGuide->slug) }}" class="mt-3 inline-block text-sm font-semibold text-fit underline">Read the size guide</a>
                    @endif
                </div>

                <div class="mt-5 flex flex-wrap justify-between gap-2 text-sm" x-show="!showForm" x-cloak>
                    <button type="button" class="font-semibold text-fit underline" @click="clear">Edit measurements</button>
                    <button type="button" class="text-muted underline" @click="forget" x-show="remember">Forget my measurements</button>
                </div>
            </div>
        </section>
    </div>
</div>

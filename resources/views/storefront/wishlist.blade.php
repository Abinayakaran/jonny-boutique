<x-layouts.storefront :seo="$seo">
    <div class="container-page py-6" x-data="wishlistPage">
        <p class="eyebrow">Saved in this browser</p>
        <h1 class="mt-1 text-3xl font-bold tracking-tight sm:text-4xl">Your wishlist</h1>
        <p class="mt-1 text-sm text-muted">Saved on this device only — no account needed.</p>

        <div x-show="empty" class="card mt-6 p-10 text-center">
            <p class="text-lg font-semibold">Your wishlist is empty.</p>
            <p class="mt-1 text-muted">Tap the heart on any product to save it here.</p>
            <a href="{{ route('home') }}" class="btn-primary mt-5">Start shopping</a>
        </div>

        <ul x-show="!empty" x-cloak class="mt-6 grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-5" role="list">
            <template x-for="item in items" :key="item.slug">
                <li class="card relative flex flex-col overflow-hidden">
                    <a :href="item.url" class="block bg-sand-dark">
                        <img :src="item.image" :alt="item.name" width="400" height="500" loading="lazy" class="aspect-[4/5] w-full object-cover">
                    </a>
                    <div class="flex flex-1 flex-col gap-2 p-3">
                        <a :href="item.url" class="line-clamp-2 font-medium hover:text-brand-700" x-text="item.name"></a>
                        <p class="text-sm font-semibold text-brand-800" x-show="item.price">From ₹<span x-text="item.price"></span></p>
                        <div class="mt-auto flex gap-2">
                            <a :href="item.url" class="btn-primary min-h-9 flex-1 px-3 text-xs">Compare prices</a>
                            <button type="button" class="btn-ghost min-h-9 px-3 text-xs" @click="remove(item.slug)">Remove</button>
                        </div>
                    </div>
                </li>
            </template>
        </ul>
    </div>
</x-layouts.storefront>

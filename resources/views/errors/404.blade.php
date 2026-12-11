<x-layouts.storefront :seo="\App\Support\Seo\SeoData::make('Page not found')->noindex()">
    <div class="container-page py-16 text-center">
        <p class="text-7xl font-black text-brand-700/20">404</p>
        <h1 class="mt-2 text-3xl font-extrabold">We couldn't find that page</h1>
        <p class="mx-auto mt-2 max-w-md text-muted">The product may have been removed or the link may be wrong. Try searching instead.</p>
        <form action="{{ route('search') }}" method="get" class="mx-auto mt-6 flex max-w-md gap-2" role="search">
            <label for="nf-search" class="sr-only">Search</label>
            <input id="nf-search" name="q" type="search" maxlength="100" placeholder="Search Jonny Boutique" class="h-11 flex-1 rounded-full border border-line bg-white px-5 focus:border-brand-500 focus:outline-none">
            <button class="btn-primary">Search</button>
        </form>
        <a href="{{ route('home') }}" class="mt-6 inline-block font-semibold text-brand-700 hover:underline">Back to the home page</a>
    </div>
</x-layouts.storefront>

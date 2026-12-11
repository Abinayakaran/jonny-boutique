<x-layouts.admin title="Store settings" heading="Store settings" subheading="Store identity, default SEO, contact details and search-console verification.">
    <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-6" novalidate>
        @csrf @method('PUT')

        <section class="admin-card">
            <div class="admin-card-head"><h2 class="font-semibold">Store &amp; homepage SEO</h2></div>
            <div class="grid gap-4 p-5 md:grid-cols-2">
                <x-admin.field name="site_name" label="Store name" :value="$settings['site_name']" required maxlength="60" />
                <x-admin.field name="site_tagline" label="Tagline" :value="$settings['site_tagline']" maxlength="160" />
                <div x-data="counter" data-max="60" data-ideal="50" class="md:col-span-2">
                    <div class="flex justify-between"><label for="f-home_meta_title" class="admin-label">Home page title tag <span class="text-deal">*</span></label><span class="text-xs" :class="state" x-text="text"></span></div>
                    <input id="f-home_meta_title" name="home_meta_title" value="{{ old('home_meta_title', $settings['home_meta_title']) }}" maxlength="70" required class="admin-input">
                    @error('home_meta_title')<p class="admin-error">{{ $message }}</p>@enderror
                </div>
                <div x-data="counter" data-max="160" data-ideal="140" class="md:col-span-2">
                    <div class="flex justify-between"><label for="f-default_meta_description" class="admin-label">Default meta description <span class="text-deal">*</span></label><span class="text-xs" :class="state" x-text="text"></span></div>
                    <textarea id="f-default_meta_description" name="default_meta_description" rows="2" maxlength="170" required class="admin-textarea">{{ old('default_meta_description', $settings['default_meta_description']) }}</textarea>
                    <p class="admin-help">Used on the home page and any page without its own description.</p>
                    @error('default_meta_description')<p class="admin-error">{{ $message }}</p>@enderror
                </div>
            </div>
        </section>

        <section class="admin-card">
            <div class="admin-card-head"><h2 class="font-semibold">Contact &amp; social</h2><span class="text-xs text-muted">Shown in the footer and in Google's Organization data</span></div>
            <div class="grid gap-4 p-5 md:grid-cols-2">
                <x-admin.field name="contact_email" type="email" label="Customer email" :value="$settings['contact_email']" maxlength="120" />
                <x-admin.field name="contact_phone" type="tel" label="Phone / WhatsApp" :value="$settings['contact_phone']" maxlength="30" />
                <x-admin.field name="business_address" type="textarea" rows="2" label="Business address" :value="$settings['business_address']" maxlength="300" class="md:col-span-2" />
                <x-admin.field name="social_instagram" type="url" label="Instagram URL" :value="$settings['social_instagram']" placeholder="https://instagram.com/…" />
                <x-admin.field name="social_facebook" type="url" label="Facebook URL" :value="$settings['social_facebook']" placeholder="https://facebook.com/…" />
                <x-admin.field name="social_youtube" type="url" label="YouTube URL" :value="$settings['social_youtube']" placeholder="https://youtube.com/…" />
            </div>
        </section>

        <section class="admin-card">
            <div class="admin-card-head"><h2 class="font-semibold">Search console verification</h2></div>
            <div class="grid gap-4 p-5 md:grid-cols-2">
                <x-admin.field name="google_site_verification" label="Google Search Console code" :value="$settings['google_site_verification']" maxlength="100" help="From the HTML-tag method: paste only the content=&quot;…&quot; value." />
                <x-admin.field name="bing_site_verification" label="Bing Webmaster code" :value="$settings['bing_site_verification']" maxlength="100" />
                <div class="rounded-lg bg-sand/60 p-4 text-sm md:col-span-2">
                    <p class="font-semibold">Submit your sitemap</p>
                    <p class="mt-1 text-muted">After verifying, add this sitemap in Search Console and Bing Webmaster Tools:</p>
                    <code class="mt-2 block break-all rounded bg-white px-3 py-2 text-xs">{{ route('sitemap.index') }}</code>
                </div>
            </div>
        </section>

        <div class="flex justify-end"><button type="submit" class="btn-primary">Save settings</button></div>
    </form>
</x-layouts.admin>

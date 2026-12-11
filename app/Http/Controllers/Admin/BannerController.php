<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Services\Media\MediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BannerController extends Controller
{
    public function index(): View
    {
        return view('admin.banners.index', ['banners' => Banner::orderBy('sort_order')->get()]);
    }

    public function create(): View
    {
        return view('admin.banners.form', ['banner' => new Banner(['is_active' => true, 'theme' => 'sand'])]);
    }

    public function store(Request $request, MediaService $media): RedirectResponse
    {
        $data = $this->validated($request);
        $data['media_id'] = $media->apply($request, 'photo', null, 'banners', $request->user());
        Banner::create($data);

        return redirect()->route('admin.banners.index')->with('success', 'Banner created.');
    }

    public function edit(Banner $banner): View
    {
        return view('admin.banners.form', ['banner' => $banner]);
    }

    public function update(Request $request, Banner $banner, MediaService $media): RedirectResponse
    {
        $data = $this->validated($request);
        $data['media_id'] = $media->apply($request, 'photo', $banner->media, 'banners', $request->user());
        $banner->update($data);

        return redirect()->route('admin.banners.index')->with('success', 'Banner saved.');
    }

    public function destroy(Banner $banner, MediaService $media): RedirectResponse
    {
        $photo = $banner->media;
        $banner->delete();
        $media->delete($photo);

        return redirect()->route('admin.banners.index')->with('success', 'Banner deleted.');
    }

    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'eyebrow' => ['nullable', 'string', 'max:60'],
            'title' => ['required', 'string', 'max:120'],
            'subtitle' => ['nullable', 'string', 'max:200'],
            'cta_label' => ['nullable', 'string', 'max:40'],
            // Banner links must stay on this site (relative path) or be https.
            'cta_url' => ['nullable', 'string', 'max:255', 'regex:#^(/[^/\s][^\s]*|/|https://[^\s]+)$#'],
            'theme' => ['required', 'in:sand,sage,plum'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            ...MediaService::rules('photo'),
        ], ['cta_url.regex' => 'Use a link on this site (starting with /) or a full https:// address.'] + MediaService::messages('photo', 'Photo'));

        unset($validated['photo'], $validated['photo_alt'], $validated['photo_remove']);

        return array_merge($validated, [
            'sort_order' => (int) $request->input('sort_order', 0),
            'is_active' => $request->boolean('is_active'),
        ]);
    }
}

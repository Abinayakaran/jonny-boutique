<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Media;
use App\Models\Setting;
use App\Observers\CatalogCacheObserver;
use App\Services\Audit\ActivityLogger;
use App\Services\Media\MediaService;
use App\Support\HomeContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Edit every home page section: visibility, wording and photographs.
 */
class HomePageController extends Controller
{
    public function edit(): View
    {
        HomeContent::flush();
        $fields = HomeContent::fields();

        return view('admin.home.edit', [
            'sections' => HomeContent::SECTIONS,
            'values' => collect($fields)->mapWithKeys(fn ($f, $k) => [$k => HomeContent::get($k)])->all(),
            'images' => collect($fields)->filter(fn ($f) => $f[0] === 'image')->mapWithKeys(fn ($f, $k) => [$k => HomeContent::image($k)])->all(),
            'banners' => Banner::with('media')->orderBy('sort_order')->get(),
        ]);
    }

    public function update(Request $request, MediaService $media): RedirectResponse
    {
        $rules = [];
        $messages = [];
        foreach (HomeContent::fields() as $key => $f) {
            if ($f[0] === 'image') {
                $rules += MediaService::rules($key);
                $messages += MediaService::messages($key, $f[1]);
            } elseif ($f[0] === 'toggle') {
                $rules[$key] = ['nullable', 'boolean'];
            } else {
                $rules[$key] = ['nullable', 'string', 'max:'.($f[3] ?? 255)];
            }
        }
        $request->validate($rules, $messages);

        HomeContent::flush();
        $changed = [];

        DB::transaction(function () use ($request, $media, &$changed) {
            foreach (HomeContent::fields() as $key => $f) {
                $value = match ($f[0]) {
                    'toggle' => $request->boolean($key) ? '1' : '0',
                    'text', 'textarea' => trim((string) $request->input($key, '')),
                    'image' => (string) ($media->apply($request, $key, HomeContent::image($key), 'home', $request->user()) ?? ''),
                };

                $setting = Setting::firstOrNew(['key' => HomeContent::key($key)]);
                if ($setting->value !== $value) {
                    $setting->value = $value;
                    $setting->saveQuietly();
                    $changed[] = $key;
                }
            }
        });

        // Saved quietly above to avoid one cache flush per field; flush once now.
        Setting::flushCache();
        CatalogCacheObserver::flush();
        HomeContent::flush();

        if ($changed) {
            ActivityLogger::log('home_page_updated', null, ['fields' => $changed], label: 'Home page');
        }

        return redirect()->route('admin.home.edit')->with('success', $changed ? 'Home page saved. Changes are live now.' : 'No changes to save.');
    }
}

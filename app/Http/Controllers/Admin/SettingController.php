<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings', ['settings' => Setting::allValues()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'site_name' => ['required', 'string', 'max:60'],
            'site_tagline' => ['nullable', 'string', 'max:160'],
            'home_meta_title' => ['required', 'string', 'max:70'],
            'default_meta_description' => ['required', 'string', 'max:170'],
            'contact_email' => ['nullable', 'email:rfc', 'max:120'],
            'contact_phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'business_address' => ['nullable', 'string', 'max:300'],
            'social_instagram' => ['nullable', 'url:https', 'max:255'],
            'social_facebook' => ['nullable', 'url:https', 'max:255'],
            'social_youtube' => ['nullable', 'url:https', 'max:255'],
            // Verification tokens only (not the whole <meta> tag).
            'google_site_verification' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9_\-]+$/'],
            'bing_site_verification' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9_\-]+$/'],
        ], [
            'google_site_verification.regex' => 'Paste only the code from content="…", not the whole meta tag.',
            'bing_site_verification.regex' => 'Paste only the code from content="…", not the whole meta tag.',
        ]);

        foreach ($data as $key => $value) {
            $setting = Setting::firstOrNew(['key' => $key]);
            if ($setting->value !== ($value ?? '')) {
                $setting->value = $value ?? '';
                $setting->save();
            }
        }

        return redirect()->route('admin.settings')->with('success', 'Settings saved.');
    }
}

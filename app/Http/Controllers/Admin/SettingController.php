<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        Gate::authorize('manage-settings');

        return view('admin.settings.edit', [
            'settings' => Setting::allMap(),
            'mediaItems' => Media::query()->latest()->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('manage-settings');

        $validated = $request->validate([
            'organisation_name' => ['required', 'string', 'max:255'],
            'organisation_acronym' => ['required', 'string', 'max:32'],
            'motto' => ['required', 'string', 'max:255'],
            'established_year' => ['required', 'string', 'max:20'],
            'registration_number' => ['required', 'string', 'max:50'],
            'country' => ['required', 'string', 'max:80'],
            'phone_primary' => ['required', 'string', 'max:40'],
            'phone_secondary' => ['nullable', 'string', 'max:40'],
            'office_1_label' => ['required', 'string', 'max:100'],
            'office_1_address' => ['required', 'string', 'max:255'],
            'office_2_label' => ['nullable', 'string', 'max:100'],
            'office_2_address' => ['nullable', 'string', 'max:255'],
            'logo_media_id' => ['nullable', 'integer', 'exists:media,id'],
            'footer_description' => ['nullable', 'string', 'max:600'],
            'social_facebook' => ['nullable', 'url', 'max:255'],
            'social_instagram' => ['nullable', 'url', 'max:255'],
            'social_linkedin' => ['nullable', 'url', 'max:255'],
            'social_x' => ['nullable', 'url', 'max:255'],
            'seo_default_title' => ['required', 'string', 'max:255'],
            'seo_default_description' => ['required', 'string', 'max:500'],
        ]);

        $groups = [
            'organisation_name' => 'identity',
            'organisation_acronym' => 'identity',
            'motto' => 'identity',
            'established_year' => 'identity',
            'registration_number' => 'identity',
            'country' => 'identity',
            'logo_media_id' => 'identity',
            'phone_primary' => 'contact',
            'phone_secondary' => 'contact',
            'office_1_label' => 'contact',
            'office_1_address' => 'contact',
            'office_2_label' => 'contact',
            'office_2_address' => 'contact',
            'footer_description' => 'footer',
            'social_facebook' => 'social',
            'social_instagram' => 'social',
            'social_linkedin' => 'social',
            'social_x' => 'social',
            'seo_default_title' => 'seo',
            'seo_default_description' => 'seo',
        ];

        foreach ($groups as $key => $group) {
            $value = $validated[$key] ?? null;
            Setting::setValue($key, $value !== null && $value !== '' ? (string) $value : null, $group);
        }

        return back()->with('status', 'Website settings updated.');
    }
}

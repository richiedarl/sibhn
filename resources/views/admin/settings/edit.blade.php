@extends('layouts.admin')

@section('title', 'Website Settings')
@section('page_title', 'Website Settings')

@section('content')
    <p class="mb-6 text-sm text-muted">
        Manage SIBHN’s public organisational details, contact channels, footer copy, optional verified social links, and SEO defaults. Leave social links blank if official accounts are not yet verified.
    </p>

    <form action="{{ route('admin.settings.update') }}" method="POST" class="space-y-8 border border-rule bg-white p-6 sm:p-8">
        @csrf
        @method('PUT')

        <section class="space-y-5">
            <h2 class="border-b border-rule pb-2 text-base font-bold text-forest">Organisation Identity</h2>
            <div class="grid gap-6 sm:grid-cols-12">
                <div class="sm:col-span-6">
                    <label for="organisation_name" class="block text-sm font-semibold text-forest">Organisation Name *</label>
                    <input type="text" id="organisation_name" name="organisation_name" value="{{ old('organisation_name', $settings['organisation_name'] ?? '') }}" required class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <label for="organisation_acronym" class="block text-sm font-semibold text-forest">Acronym *</label>
                    <input type="text" id="organisation_acronym" name="organisation_acronym" value="{{ old('organisation_acronym', $settings['organisation_acronym'] ?? '') }}" required class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <label for="established_year" class="block text-sm font-semibold text-forest">Established *</label>
                    <input type="text" id="established_year" name="established_year" value="{{ old('established_year', $settings['established_year'] ?? '') }}" required class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <label for="registration_number" class="block text-sm font-semibold text-forest">Reg. No. *</label>
                    <input type="text" id="registration_number" name="registration_number" value="{{ old('registration_number', $settings['registration_number'] ?? '') }}" required class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
                </div>
            </div>

            <div class="grid gap-6 sm:grid-cols-12">
                <div class="sm:col-span-9">
                    <label for="motto" class="block text-sm font-semibold text-forest">Motto *</label>
                    <input type="text" id="motto" name="motto" value="{{ old('motto', $settings['motto'] ?? '') }}" required class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
                </div>
                <div class="sm:col-span-3">
                    <label for="country" class="block text-sm font-semibold text-forest">Country *</label>
                    <input type="text" id="country" name="country" value="{{ old('country', $settings['country'] ?? '') }}" required class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
                </div>
            </div>

            @include('admin.partials.media-picker', [
                'mediaItems' => $mediaItems,
                'selectedId' => $settings['logo_media_id'] ?? null,
                'fieldName' => 'logo_media_id',
                'label' => 'Organisation Logo (Optional — defaults to SB emblem if unset)',
                'allowUpload' => false,
            ])
        </section>

        <section class="space-y-5 border-t border-rule pt-6">
            <h2 class="border-b border-rule pb-2 text-base font-bold text-forest">Telephone &amp; Office Locations</h2>
            <div class="grid gap-6 sm:grid-cols-2">
                <div>
                    <label for="phone_primary" class="block text-sm font-semibold text-forest">Primary Telephone *</label>
                    <input type="text" id="phone_primary" name="phone_primary" value="{{ old('phone_primary', $settings['phone_primary'] ?? '') }}" required class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="phone_secondary" class="block text-sm font-semibold text-forest">Secondary Telephone</label>
                    <input type="text" id="phone_secondary" name="phone_secondary" value="{{ old('phone_secondary', $settings['phone_secondary'] ?? '') }}" class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
                </div>
            </div>

            <div class="grid gap-6 sm:grid-cols-2">
                <div>
                    <label for="office_1_label" class="block text-sm font-semibold text-forest">Office 1 Label *</label>
                    <input type="text" id="office_1_label" name="office_1_label" value="{{ old('office_1_label', $settings['office_1_label'] ?? '') }}" required class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
                    <label for="office_1_address" class="mt-3 block text-sm font-semibold text-forest">Office 1 Address *</label>
                    <input type="text" id="office_1_address" name="office_1_address" value="{{ old('office_1_address', $settings['office_1_address'] ?? '') }}" required class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="office_2_label" class="block text-sm font-semibold text-forest">Office 2 Label</label>
                    <input type="text" id="office_2_label" name="office_2_label" value="{{ old('office_2_label', $settings['office_2_label'] ?? '') }}" class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
                    <label for="office_2_address" class="mt-3 block text-sm font-semibold text-forest">Office 2 Address</label>
                    <input type="text" id="office_2_address" name="office_2_address" value="{{ old('office_2_address', $settings['office_2_address'] ?? '') }}" class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
                </div>
            </div>
        </section>

        <section class="space-y-5 border-t border-rule pt-6">
            <h2 class="border-b border-rule pb-2 text-base font-bold text-forest">Footer, Verified Social Links &amp; SEO Defaults</h2>
            <div>
                <label for="footer_description" class="block text-sm font-semibold text-forest">Footer Summary</label>
                <textarea id="footer_description" name="footer_description" rows="2" class="mt-1.5 w-full border border-rule px-3 py-2 text-sm">{{ old('footer_description', $settings['footer_description'] ?? '') }}</textarea>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="social_facebook" class="block text-xs font-semibold text-forest">Verified Facebook URL (Optional)</label>
                    <input type="url" id="social_facebook" name="social_facebook" value="{{ old('social_facebook', $settings['social_facebook'] ?? '') }}" placeholder="https://..." class="mt-1 min-h-10 w-full border border-rule px-3 py-1.5 text-sm">
                </div>
                <div>
                    <label for="social_instagram" class="block text-xs font-semibold text-forest">Verified Instagram URL (Optional)</label>
                    <input type="url" id="social_instagram" name="social_instagram" value="{{ old('social_instagram', $settings['social_instagram'] ?? '') }}" placeholder="https://..." class="mt-1 min-h-10 w-full border border-rule px-3 py-1.5 text-sm">
                </div>
                <div>
                    <label for="social_linkedin" class="block text-xs font-semibold text-forest">Verified LinkedIn URL (Optional)</label>
                    <input type="url" id="social_linkedin" name="social_linkedin" value="{{ old('social_linkedin', $settings['social_linkedin'] ?? '') }}" placeholder="https://..." class="mt-1 min-h-10 w-full border border-rule px-3 py-1.5 text-sm">
                </div>
                <div>
                    <label for="social_x" class="block text-xs font-semibold text-forest">Verified X URL (Optional)</label>
                    <input type="url" id="social_x" name="social_x" value="{{ old('social_x', $settings['social_x'] ?? '') }}" placeholder="https://..." class="mt-1 min-h-10 w-full border border-rule px-3 py-1.5 text-sm">
                </div>
            </div>

            <div class="grid gap-6 sm:grid-cols-2">
                <div>
                    <label for="seo_default_title" class="block text-sm font-semibold text-forest">Default SEO Title *</label>
                    <input type="text" id="seo_default_title" name="seo_default_title" value="{{ old('seo_default_title', $settings['seo_default_title'] ?? '') }}" required class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="seo_default_description" class="block text-sm font-semibold text-forest">Default SEO Description *</label>
                    <input type="text" id="seo_default_description" name="seo_default_description" value="{{ old('seo_default_description', $settings['seo_default_description'] ?? '') }}" required class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
                </div>
            </div>
        </section>

        <div class="border-t border-rule pt-6 text-right">
            <button type="submit" class="bg-forest px-6 py-3 text-sm font-semibold text-white hover:bg-forest-deep">
                Save Website Settings
            </button>
        </div>
    </form>
@endsection

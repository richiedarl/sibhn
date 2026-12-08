@extends('layouts.admin')

@section('title', $isEdit ? 'Edit Author' : 'Add Author')
@section('page_title', $isEdit ? 'Edit Author Profile' : 'New Author Profile')

@section('content')
    @include('admin.blog._nav')

    <div class="mb-6">
        <a href="{{ route('admin.blog.authors.index') }}" class="text-sm font-semibold text-forest hover:underline">&larr; Back to Authors</a>
    </div>

    @php
        $socials = is_array($author->social_links) ? $author->social_links : [];
    @endphp

    <form
        action="{{ $isEdit ? route('admin.blog.authors.update', $author) : route('admin.blog.authors.store') }}"
        method="POST"
        enctype="multipart/form-data"
        class="space-y-6 border border-rule bg-white p-6 sm:p-8"
        x-data="{
            name: @js(old('name', $author->name)),
            slug: @js(old('slug', $author->slug)),
            generateSlug() {
                this.slug = (this.name || '').toLowerCase().trim().replace(/[^a-z0-9\s-]/g, '').replace(/\s+/g, '-').replace(/-+/g, '-');
            }
        }"
    >
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="grid gap-6 sm:grid-cols-2">
            <div>
                <label for="name" class="block text-sm font-semibold text-forest">Author Name *</label>
                <input type="text" id="name" name="name" x-model="name" required class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
            </div>

            <div>
                <div class="flex items-center justify-between">
                    <label for="slug" class="block text-sm font-semibold text-forest">URL Slug *</label>
                    <button type="button" @click="generateSlug()" class="text-xs font-semibold text-gold-deep hover:underline">Generate from name</button>
                </div>
                <input type="text" id="slug" name="slug" x-model="slug" required class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
            </div>
        </div>

        <div class="grid gap-6 sm:grid-cols-2">
            <div>
                <label for="role_title" class="block text-sm font-semibold text-forest">Role or Professional Description</label>
                <input type="text" id="role_title" name="role_title" value="{{ old('role_title', $author->role_title) }}" placeholder="e.g. Programmes Lead / Community Educator" class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
            </div>

            <div class="flex items-end pb-2">
                <label class="inline-flex items-center gap-2.5 text-sm font-semibold text-forest">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $author->is_active)) class="h-4 w-4 accent-forest">
                    <span>Author profile is active publicly</span>
                </label>
            </div>
        </div>

        <div>
            <label for="bio" class="block text-sm font-semibold text-forest">Biography</label>
            <textarea id="bio" name="bio" rows="4" class="mt-1.5 w-full border border-rule px-3 py-2 text-sm">{{ old('bio', $author->bio) }}</textarea>
        </div>

        @include('admin.partials.media-picker', [
            'mediaItems' => $mediaItems,
            'selectedId' => $author->media_id,
            'fieldName' => 'media_id',
            'label' => 'Profile Photograph',
        ])

        <fieldset class="space-y-4 border border-rule bg-ivory/40 p-5">
            <legend class="px-2 text-sm font-semibold text-forest">Optional Website &amp; Social Profiles</legend>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="website_url" class="block text-xs font-semibold uppercase tracking-wider text-forest">Website URL</label>
                    <input type="url" id="website_url" name="website_url" value="{{ old('website_url', $author->website_url) }}" placeholder="https://..." class="mt-1 min-h-10 w-full border border-rule bg-white px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="social_linkedin" class="block text-xs font-semibold uppercase tracking-wider text-forest">LinkedIn</label>
                    <input type="url" id="social_linkedin" name="social_linkedin" value="{{ old('social_linkedin', $socials['LinkedIn'] ?? '') }}" placeholder="https://linkedin.com/in/..." class="mt-1 min-h-10 w-full border border-rule bg-white px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="social_x" class="block text-xs font-semibold uppercase tracking-wider text-forest">X (Twitter)</label>
                    <input type="url" id="social_x" name="social_x" value="{{ old('social_x', $socials['X'] ?? '') }}" placeholder="https://x.com/..." class="mt-1 min-h-10 w-full border border-rule bg-white px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="social_facebook" class="block text-xs font-semibold uppercase tracking-wider text-forest">Facebook</label>
                    <input type="url" id="social_facebook" name="social_facebook" value="{{ old('social_facebook', $socials['Facebook'] ?? '') }}" placeholder="https://facebook.com/..." class="mt-1 min-h-10 w-full border border-rule bg-white px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="social_instagram" class="block text-xs font-semibold uppercase tracking-wider text-forest">Instagram</label>
                    <input type="url" id="social_instagram" name="social_instagram" value="{{ old('social_instagram', $socials['Instagram'] ?? '') }}" placeholder="https://instagram.com/..." class="mt-1 min-h-10 w-full border border-rule bg-white px-3 py-2 text-sm">
                </div>
            </div>
        </fieldset>

        <div class="border-t border-rule pt-6 text-right">
            <button type="submit" class="bg-forest px-6 py-3 text-sm font-semibold text-white hover:bg-forest-deep">
                {{ $isEdit ? 'Save Author Profile' : 'Create Author Profile' }}
            </button>
        </div>
    </form>
@endsection

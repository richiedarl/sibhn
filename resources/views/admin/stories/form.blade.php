@extends('layouts.admin')

@section('title', $isEdit ? 'Edit Story' : 'Create Story')
@section('page_title', $isEdit ? 'Edit Story' : 'Write New Story')

@section('content')
    <div class="mb-6 flex items-center justify-between">
        <a href="{{ route('admin.stories.index') }}" class="text-sm font-semibold text-forest hover:underline">&larr; Back to Stories</a>
        @if ($isEdit && $story->status === 'published')
            <a href="{{ route('stories.show', $story->slug) }}" target="_blank" class="text-sm font-semibold text-gold-deep hover:underline">
                View Public Story &rarr;
            </a>
        @endif
    </div>

    <form
        action="{{ $isEdit ? route('admin.stories.update', $story) : route('admin.stories.store') }}"
        method="POST"
        enctype="multipart/form-data"
        class="space-y-7 border border-rule bg-white p-6 sm:p-8"
        x-data="{
            title: @js(old('title', $story->title)),
            slug: @js(old('slug', $story->slug)),
            generateSlug() {
                this.slug = this.title
                    .toLowerCase()
                    .trim()
                    .replace(/[^a-z0-9\s-]/g, '')
                    .replace(/\s+/g, '-')
                    .replace(/-+/g, '-');
            }
        }"
    >
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="grid gap-6 sm:grid-cols-2">
            <div>
                <label for="title" class="block text-sm font-semibold text-forest">Headline / Title *</label>
                <input type="text" id="title" name="title" x-model="title" required class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
            </div>

            <div>
                <div class="flex items-center justify-between">
                    <label for="slug" class="block text-sm font-semibold text-forest">URL Slug *</label>
                    <button type="button" @click="generateSlug()" class="text-xs font-semibold text-gold-deep hover:underline">
                        Generate from title
                    </button>
                </div>
                <input type="text" id="slug" name="slug" x-model="slug" required class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
            </div>
        </div>

        <div class="grid gap-6 sm:grid-cols-3">
            <div>
                <label for="programme_id" class="block text-sm font-semibold text-forest">Related Programme</label>
                <select id="programme_id" name="programme_id" class="mt-1.5 min-h-11 w-full border border-rule bg-white px-3 py-2 text-sm">
                    <option value="">-- Unassigned --</option>
                    @foreach ($programmes as $programme)
                        <option value="{{ $programme->id }}" @selected((string) old('programme_id', $story->programme_id) === (string) $programme->id)>
                            {{ $programme->title }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="category" class="block text-sm font-semibold text-forest">Category Label</label>
                <input type="text" id="category" name="category" value="{{ old('category', $story->category) }}" placeholder="e.g. Women's Economic Empowerment" class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
            </div>

            <div>
                <label for="location" class="block text-sm font-semibold text-forest">Location</label>
                <input type="text" id="location" name="location" value="{{ old('location', $story->location) }}" placeholder="e.g. Ndoru, Ikwano LGA, Abia State" class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
            </div>
        </div>

        <div class="grid gap-6 sm:grid-cols-3">
            <div>
                <label for="published_at" class="block text-sm font-semibold text-forest">Publication Date</label>
                <input type="date" id="published_at" name="published_at" value="{{ old('published_at', $story->published_at?->format('Y-m-d')) }}" class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
                <p class="mt-1 text-xs text-muted">Future dates stay hidden publicly until that date.</p>
            </div>

            <div>
                <label for="published_label" class="block text-sm font-semibold text-forest">Display Period Label</label>
                <input type="text" id="published_label" name="published_label" value="{{ old('published_label', $story->published_label) }}" placeholder="e.g. 2025 Outreach Update" class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
            </div>

            <div>
                <label for="status" class="block text-sm font-semibold text-forest">Status *</label>
                <select id="status" name="status" required class="mt-1.5 min-h-11 w-full border border-rule bg-white px-3 py-2 text-sm">
                    <option value="draft" @selected(old('status', $story->status) === 'draft')>Draft (Hidden from public)</option>
                    <option value="published" @selected(old('status', $story->status) === 'published')>Published</option>
                </select>
            </div>
        </div>

        <div>
            <label for="excerpt" class="block text-sm font-semibold text-forest">Summary / Excerpt *</label>
            <textarea id="excerpt" name="excerpt" rows="3" required class="mt-1.5 w-full border border-rule px-3 py-2 text-sm">{{ old('excerpt', $story->excerpt) }}</textarea>
        </div>

        <div>
            <label for="content" class="block text-sm font-semibold text-forest">Main Story Content *</label>
            <p class="mt-0.5 text-xs text-muted">Separate paragraphs with a blank line. No HTML tags needed.</p>
            <textarea id="content" name="content" rows="10" required class="mt-1.5 w-full border border-rule px-3 py-2 text-sm leading-relaxed">{{ old('content', $story->content) }}</textarea>
        </div>

        @include('admin.partials.media-picker', [
            'mediaItems' => $mediaItems,
            'selectedId' => $story->media_id,
            'fieldName' => 'media_id',
            'label' => 'Featured Story Photograph',
        ])

        <div class="grid gap-6 border-t border-rule pt-6 sm:grid-cols-2">
            <div>
                <label for="seo_title" class="block text-sm font-semibold text-forest">SEO Title (Optional)</label>
                <input type="text" id="seo_title" name="seo_title" value="{{ old('seo_title', $story->seo_title) }}" class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
            </div>
            <div>
                <label for="seo_description" class="block text-sm font-semibold text-forest">SEO Meta Description (Optional)</label>
                <input type="text" id="seo_description" name="seo_description" value="{{ old('seo_description', $story->seo_description) }}" class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-4 border-t border-rule pt-6">
            <label class="inline-flex items-center gap-2.5 text-sm font-semibold text-forest">
                <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $story->is_featured)) class="h-4 w-4 accent-forest">
                <span>Feature as the lead story on Stories &amp; Updates</span>
            </label>

            <button type="submit" class="bg-forest px-6 py-3 text-sm font-semibold text-white hover:bg-forest-deep">
                {{ $isEdit ? 'Save Story Changes' : 'Save Story' }}
            </button>
        </div>
    </form>
@endsection

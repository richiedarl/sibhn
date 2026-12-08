@extends('layouts.admin')

@section('title', $isEdit ? 'Edit Programme' : 'Create Programme')
@section('page_title', $isEdit ? 'Edit Programme' : 'Create Programme')

@section('content')
    @php
        $selectedSdgs = old('sdgs', $programme->sdgs ?? []);
        $objectivesText = old('objectives_text', implode("\n", $programme->objectives ?? []));
        $activitiesText = old('activities_text', implode("\n", $programme->activities ?? []));
    @endphp

    <div class="mb-6 flex items-center justify-between">
        <a href="{{ route('admin.programmes.index') }}" class="text-sm font-semibold text-forest hover:underline">&larr; Back to Programmes</a>
        @if ($isEdit && $programme->is_published)
            <a href="{{ route('programmes.show', $programme->slug) }}" target="_blank" class="text-sm font-semibold text-gold-deep hover:underline">
                View Public Page &rarr;
            </a>
        @endif
    </div>

    <form
        action="{{ $isEdit ? route('admin.programmes.update', $programme) : route('admin.programmes.store') }}"
        method="POST"
        enctype="multipart/form-data"
        class="space-y-8 border border-rule bg-white p-6 sm:p-8"
        x-data="{
            title: @js(old('title', $programme->title)),
            slug: @js(old('slug', $programme->slug)),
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

        <div class="grid gap-6 sm:grid-cols-12">
            <div class="sm:col-span-2">
                <label for="number" class="block text-sm font-semibold text-forest">Label No.</label>
                <input type="text" id="number" name="number" value="{{ old('number', $programme->number) }}" placeholder="01" class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
            </div>

            <div class="sm:col-span-7">
                <label for="title" class="block text-sm font-semibold text-forest">Programme Title *</label>
                <input type="text" id="title" name="title" x-model="title" required class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
            </div>

            <div class="sm:col-span-3">
                <label for="sort_order" class="block text-sm font-semibold text-forest">Display Order *</label>
                <input type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', $programme->sort_order) }}" min="0" required class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
            </div>
        </div>

        <div class="grid gap-6 sm:grid-cols-2">
            <div>
                <label for="short_title" class="block text-sm font-semibold text-forest">Short Title (Navigation / Footer)</label>
                <input type="text" id="short_title" name="short_title" value="{{ old('short_title', $programme->short_title) }}" class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
            </div>

            <div>
                <div class="flex items-center justify-between">
                    <label for="slug" class="block text-sm font-semibold text-forest">URL Slug *</label>
                    <button type="button" @click="generateSlug()" class="text-xs font-semibold text-gold-deep hover:underline">
                        Generate from title
                    </button>
                </div>
                <input type="text" id="slug" name="slug" x-model="slug" required class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
                <p class="mt-1 text-xs text-muted">Changing an existing slug automatically saves a 301 redirect from the previous URL.</p>
            </div>
        </div>

        <div>
            <label for="summary" class="block text-sm font-semibold text-forest">Brief Introduction / Summary *</label>
            <textarea id="summary" name="summary" rows="3" required class="mt-1.5 w-full border border-rule px-3 py-2 text-sm">{{ old('summary', $programme->summary) }}</textarea>
        </div>

        <div>
            <label for="overview" class="block text-sm font-semibold text-forest">Detailed Overview *</label>
            <textarea id="overview" name="overview" rows="4" required class="mt-1.5 w-full border border-rule px-3 py-2 text-sm">{{ old('overview', $programme->overview) }}</textarea>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <div>
                <label for="objectives_text" class="block text-sm font-semibold text-forest">Programme Objectives (one per line)</label>
                <textarea id="objectives_text" name="objectives_text" rows="5" class="mt-1.5 w-full border border-rule px-3 py-2 text-sm">{{ $objectivesText }}</textarea>
            </div>
            <div>
                <label for="activities_text" class="block text-sm font-semibold text-forest">Core Activities (one per line)</label>
                <textarea id="activities_text" name="activities_text" rows="5" class="mt-1.5 w-full border border-rule px-3 py-2 text-sm">{{ $activitiesText }}</textarea>
            </div>
        </div>

        <div>
            <label for="beneficiaries" class="block text-sm font-semibold text-forest">Beneficiaries Description</label>
            <textarea id="beneficiaries" name="beneficiaries" rows="3" class="mt-1.5 w-full border border-rule px-3 py-2 text-sm">{{ old('beneficiaries', $programme->beneficiaries) }}</textarea>
        </div>

        <fieldset class="border border-rule p-4">
            <legend class="px-2 text-sm font-semibold text-forest">UN Sustainable Development Goals Alignment</legend>
            <div class="mt-2 grid gap-2 sm:grid-cols-3">
                @foreach ($sdgOptions as $sdg)
                    <label class="inline-flex items-center gap-2 text-sm text-ink">
                        <input type="checkbox" name="sdgs[]" value="{{ $sdg['code'] }}" @checked(in_array($sdg['code'], $selectedSdgs, true)) class="h-4 w-4 accent-forest">
                        <span><strong>{{ $sdg['code'] }}</strong>: {{ $sdg['title'] }}</span>
                    </label>
                @endforeach
            </div>
        </fieldset>

        @include('admin.partials.media-picker', [
            'mediaItems' => $mediaItems,
            'selectedId' => $programme->media_id,
            'fieldName' => 'media_id',
            'label' => 'Programme Featured Image',
        ])

        <div class="grid gap-6 border-t border-rule pt-6 sm:grid-cols-2">
            <div>
                <label for="seo_title" class="block text-sm font-semibold text-forest">SEO Title (Optional)</label>
                <input type="text" id="seo_title" name="seo_title" value="{{ old('seo_title', $programme->seo_title) }}" class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
            </div>
            <div>
                <label for="seo_description" class="block text-sm font-semibold text-forest">SEO Meta Description (Optional)</label>
                <input type="text" id="seo_description" name="seo_description" value="{{ old('seo_description', $programme->seo_description) }}" class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-4 border-t border-rule pt-6">
            <label class="inline-flex items-center gap-2.5 text-sm font-semibold text-forest">
                <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $programme->is_published)) class="h-4 w-4 accent-forest">
                <span>Published on public website</span>
            </label>

            <button type="submit" class="bg-forest px-6 py-3 text-sm font-semibold text-white hover:bg-forest-deep">
                {{ $isEdit ? 'Save Programme Changes' : 'Create Programme' }}
            </button>
        </div>
    </form>
@endsection

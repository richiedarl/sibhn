@extends('layouts.admin')

@section('title', $isEdit ? 'Edit Impact Record' : 'Add Impact Record')
@section('page_title', $isEdit ? 'Edit Impact Record' : 'Add Impact Record')

@section('content')
    @php
        $highlightsText = old('highlights_text', implode("\n", $record->highlights ?? []));
    @endphp

    <div class="mb-6 flex items-center justify-between">
        <a href="{{ route('admin.impact.index') }}" class="text-sm font-semibold text-forest hover:underline">&larr; Back to Impact Records</a>
        <a href="{{ route('impact') }}" target="_blank" class="text-sm font-semibold text-gold-deep hover:underline">View Public Impact Page &rarr;</a>
    </div>

    <form
        action="{{ $isEdit ? route('admin.impact.update', $record) : route('admin.impact.store') }}"
        method="POST"
        enctype="multipart/form-data"
        class="space-y-7 border border-rule bg-white p-6 sm:p-8"
    >
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="grid gap-6 sm:grid-cols-12">
            <div class="sm:col-span-4">
                <label for="record_type" class="block text-sm font-semibold text-forest">Record Type *</label>
                <select id="record_type" name="record_type" required class="mt-1.5 min-h-11 w-full border border-rule bg-white px-3 py-2 text-sm">
                    <option value="timeline" @selected(old('record_type', $record->record_type) === 'timeline')>Chronological Timeline Outreach</option>
                    <option value="justice_featured" @selected(old('record_type', $record->record_type) === 'justice_featured')>Featured Justice-Sector Intervention</option>
                </select>
            </div>

            <div class="sm:col-span-5">
                <label for="title" class="block text-sm font-semibold text-forest">Intervention / Programme Name *</label>
                <input type="text" id="title" name="title" value="{{ old('title', $record->title) }}" required class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
            </div>

            <div class="sm:col-span-3">
                <label for="year" class="block text-sm font-semibold text-forest">Year (Timeline)</label>
                <input type="number" id="year" name="year" value="{{ old('year', $record->year) }}" min="2015" max="2100" placeholder="2025" class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
            </div>
        </div>

        <div class="grid gap-6 sm:grid-cols-3">
            <div>
                <label for="location" class="block text-sm font-semibold text-forest">Location</label>
                <input type="text" id="location" name="location" value="{{ old('location', $record->location) }}" placeholder="e.g. Ndoru, Ikwano LGA, Abia State" class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
            </div>
            <div>
                <label for="lga_community" class="block text-sm font-semibold text-forest">LGA / Community</label>
                <input type="text" id="lga_community" name="lga_community" value="{{ old('lga_community', $record->lga_community) }}" class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
            </div>
            <div>
                <label for="beneficiary_figure" class="block text-sm font-semibold text-forest">Documented Beneficiary Figure</label>
                <input type="text" id="beneficiary_figure" name="beneficiary_figure" value="{{ old('beneficiary_figure', $record->beneficiary_figure) }}" placeholder="Leave blank if not documented" class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
            </div>
        </div>

        <div>
            <label for="description" class="block text-sm font-semibold text-forest">Description *</label>
            <textarea id="description" name="description" rows="4" required class="mt-1.5 w-full border border-rule px-3 py-2 text-sm">{{ old('description', $record->description) }}</textarea>
        </div>

        <div>
            <label for="highlights_text" class="block text-sm font-semibold text-forest">Key Highlights (Optional, one per line)</label>
            <textarea id="highlights_text" name="highlights_text" rows="3" class="mt-1.5 w-full border border-rule px-3 py-2 text-sm">{{ $highlightsText }}</textarea>
        </div>

        <div class="grid gap-6 sm:grid-cols-3">
            <div>
                <label for="programme_id" class="block text-sm font-semibold text-forest">Related Programme</label>
                <select id="programme_id" name="programme_id" class="mt-1.5 min-h-11 w-full border border-rule bg-white px-3 py-2 text-sm">
                    <option value="">-- None --</option>
                    @foreach ($programmes as $programme)
                        <option value="{{ $programme->id }}" @selected((string) old('programme_id', $record->programme_id) === (string) $programme->id)>
                            {{ $programme->title }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="story_id" class="block text-sm font-semibold text-forest">Related Story</label>
                <select id="story_id" name="story_id" class="mt-1.5 min-h-11 w-full border border-rule bg-white px-3 py-2 text-sm">
                    <option value="">-- None --</option>
                    @foreach ($stories as $story)
                        <option value="{{ $story->id }}" @selected((string) old('story_id', $record->story_id) === (string) $story->id)>
                            {{ $story->title }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="sort_order" class="block text-sm font-semibold text-forest">Sort Order *</label>
                <input type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', $record->sort_order) }}" min="0" required class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
            </div>
        </div>

        @include('admin.partials.media-picker', [
            'mediaItems' => $mediaItems,
            'selectedId' => $record->media_id,
            'fieldName' => 'media_id',
            'label' => 'Outreach Photograph',
        ])

        <div class="flex flex-wrap items-center justify-between gap-4 border-t border-rule pt-6">
            <div class="flex flex-wrap gap-6">
                <label class="inline-flex items-center gap-2 text-sm font-semibold text-forest">
                    <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $record->is_published)) class="h-4 w-4 accent-forest">
                    <span>Published on public site</span>
                </label>
                <label class="inline-flex items-center gap-2 text-sm font-semibold text-forest">
                    <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $record->is_featured)) class="h-4 w-4 accent-forest">
                    <span>Featured record</span>
                </label>
            </div>

            <button type="submit" class="bg-forest px-6 py-3 text-sm font-semibold text-white hover:bg-forest-deep">
                {{ $isEdit ? 'Save Impact Changes' : 'Create Impact Record' }}
            </button>
        </div>
    </form>
@endsection

@extends('layouts.admin')

@section('title', $isEdit ? 'Edit Tag' : 'Add Tag')
@section('page_title', $isEdit ? 'Edit Blog Tag' : 'New Blog Tag')

@section('content')
    @include('admin.blog._nav')

    <div class="mb-6">
        <a href="{{ route('admin.blog.tags.index') }}" class="text-sm font-semibold text-forest hover:underline">&larr; Back to Tags</a>
    </div>

    <form
        action="{{ $isEdit ? route('admin.blog.tags.update', $tag) : route('admin.blog.tags.store') }}"
        method="POST"
        class="space-y-6 border border-rule bg-white p-6 sm:p-8"
        x-data="{
            name: @js(old('name', $tag->name)),
            slug: @js(old('slug', $tag->slug)),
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
                <label for="name" class="block text-sm font-semibold text-forest">Tag Name *</label>
                <input type="text" id="name" name="name" x-model="name" required class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
            </div>

            <div>
                <div class="flex items-center justify-between">
                    <label for="slug" class="block text-sm font-semibold text-forest">Slug *</label>
                    <button type="button" @click="generateSlug()" class="text-xs font-semibold text-gold-deep hover:underline">Generate from name</button>
                </div>
                <input type="text" id="slug" name="slug" x-model="slug" required class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
            </div>
        </div>

        <div>
            <label for="description" class="block text-sm font-semibold text-forest">Description (Optional)</label>
            <textarea id="description" name="description" rows="3" class="mt-1.5 w-full border border-rule px-3 py-2 text-sm">{{ old('description', $tag->description) }}</textarea>
        </div>

        <div class="border-t border-rule pt-6 text-right">
            <button type="submit" class="bg-forest px-6 py-3 text-sm font-semibold text-white hover:bg-forest-deep">
                {{ $isEdit ? 'Save Tag' : 'Create Tag' }}
            </button>
        </div>
    </form>
@endsection

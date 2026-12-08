@extends('layouts.admin')

@section('title', $isEdit ? 'Edit Category' : 'Add Category')
@section('page_title', $isEdit ? 'Edit Blog Category' : 'New Blog Category')

@section('content')
    @include('admin.blog._nav')

    <div class="mb-6">
        <a href="{{ route('admin.blog.categories.index') }}" class="text-sm font-semibold text-forest hover:underline">&larr; Back to Categories</a>
    </div>

    <form
        action="{{ $isEdit ? route('admin.blog.categories.update', $category) : route('admin.blog.categories.store') }}"
        method="POST"
        class="space-y-6 border border-rule bg-white p-6 sm:p-8"
        x-data="{
            name: @js(old('name', $category->name)),
            slug: @js(old('slug', $category->slug)),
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
                <label for="name" class="block text-sm font-semibold text-forest">Category Name *</label>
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

        <div class="grid gap-6 sm:grid-cols-3">
            <div>
                <label for="parent_id" class="block text-sm font-semibold text-forest">Parent Category (Optional)</label>
                <select id="parent_id" name="parent_id" class="mt-1.5 min-h-11 w-full border border-rule bg-white px-3 py-2 text-sm">
                    <option value="">-- Top-level Category --</option>
                    @foreach ($parentOptions as $parent)
                        <option value="{{ $parent->id }}" @selected((string) old('parent_id', $category->parent_id) === (string) $parent->id)>
                            {{ $parent->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="sort_order" class="block text-sm font-semibold text-forest">Display Order *</label>
                <input type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', $category->sort_order ?? 0) }}" min="0" required class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
            </div>

            <div class="flex items-end pb-2">
                <label class="inline-flex items-center gap-2.5 text-sm font-semibold text-forest">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active)) class="h-4 w-4 accent-forest">
                    <span>Category is active publicly</span>
                </label>
            </div>
        </div>

        <div>
            <label for="description" class="block text-sm font-semibold text-forest">Description</label>
            <textarea id="description" name="description" rows="3" class="mt-1.5 w-full border border-rule px-3 py-2 text-sm">{{ old('description', $category->description) }}</textarea>
        </div>

        <fieldset class="space-y-4 border border-rule bg-ivory/40 p-5">
            <legend class="px-2 text-sm font-semibold text-forest">Category SEO</legend>
            <div>
                <label for="seo_title" class="block text-sm font-semibold text-forest">SEO Title</label>
                <input type="text" id="seo_title" name="seo_title" value="{{ old('seo_title', $category->seo_title) }}" class="mt-1.5 min-h-11 w-full border border-rule bg-white px-3 py-2 text-sm">
            </div>
            <div>
                <label for="seo_description" class="block text-sm font-semibold text-forest">SEO Meta Description</label>
                <textarea id="seo_description" name="seo_description" rows="2" class="mt-1.5 w-full border border-rule bg-white px-3 py-2 text-sm">{{ old('seo_description', $category->seo_description) }}</textarea>
            </div>
        </fieldset>

        <div class="border-t border-rule pt-6 text-right">
            <button type="submit" class="bg-forest px-6 py-3 text-sm font-semibold text-white hover:bg-forest-deep">
                {{ $isEdit ? 'Save Category' : 'Create Category' }}
            </button>
        </div>
    </form>
@endsection

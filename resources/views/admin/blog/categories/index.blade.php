@extends('layouts.admin')

@section('title', 'Blog Categories')
@section('page_title', 'Blog Categories')

@section('content')
    @include('admin.blog._nav')

    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <p class="text-sm text-muted">
            Organise SIBHN blog articles into editorial categories with optional parent hierarchy and SEO metadata.
        </p>
        <a href="{{ route('admin.blog.categories.create') }}" class="inline-flex shrink-0 items-center justify-center bg-forest px-4 py-2.5 text-sm font-semibold text-white hover:bg-forest-deep">
            + Add Category
        </a>
    </div>

    <div class="mt-6 border border-rule bg-white">
        @if ($categories->isEmpty())
            <div class="p-10 text-center text-sm text-muted">
                No blog categories created yet.
            </div>
        @else
            <div tabindex="0" role="region" aria-label="Blog Categories" class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm">
                    <thead class="border-b border-rule bg-sage text-xs uppercase tracking-wider text-forest">
                        <tr>
                            <th scope="col" class="px-4 py-3">Order</th>
                            <th scope="col" class="px-4 py-3">Category</th>
                            <th scope="col" class="px-4 py-3">Parent</th>
                            <th scope="col" class="px-4 py-3">Articles</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-rule">
                        @foreach ($categories as $category)
                            <tr class="hover:bg-ivory/40">
                                <td class="px-4 py-3.5 font-semibold text-gold-deep">{{ $category->sort_order }}</td>
                                <th scope="row" class="px-4 py-3.5 font-normal">
                                    <p class="font-semibold text-forest">{{ $category->name }}</p>
                                    <p class="text-xs text-muted">/blog/category/{{ $category->slug }}</p>
                                </th>
                                <td class="px-4 py-3.5 text-muted">{{ $category->parent?->name ?? '—' }}</td>
                                <td class="px-4 py-3.5 font-medium text-forest">{{ $category->posts_count }}</td>
                                <td class="px-4 py-3.5">
                                    @if ($category->is_active)
                                        <span class="bg-gold-soft px-2.5 py-0.5 text-xs font-semibold text-forest">Active</span>
                                    @else
                                        <span class="bg-sage px-2.5 py-0.5 text-xs font-semibold text-muted">Inactive</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <div class="inline-flex gap-2">
                                        <a href="{{ route('admin.blog.categories.edit', $category) }}" class="border border-forest px-3 py-1 text-xs font-semibold text-forest hover:bg-forest hover:text-white">
                                            Edit
                                        </a>
                                        @can('delete', $category)
                                            <form action="{{ route('admin.blog.categories.destroy', $category) }}" method="POST" onsubmit="return confirm('Delete this category? Linked articles will become uncategorised.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="border border-[#b42318]/40 px-3 py-1 text-xs font-semibold text-[#b42318] hover:bg-[#b42318] hover:text-white">
                                                    Delete
                                                </button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-rule px-4 py-3">
                {{ $categories->links() }}
            </div>
        @endif
    </div>
@endsection

@extends('layouts.admin')

@section('title', 'Blog Authors')
@section('page_title', 'Blog Authors & Contributors')

@section('content')
    @include('admin.blog._nav')

    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <p class="text-sm text-muted">
            Public author and contributor profiles displayed on blog articles and author archive pages. Internal administrator credentials are never exposed publicly.
        </p>
        @can('create', \App\Models\BlogAuthor::class)
            <a href="{{ route('admin.blog.authors.create') }}" class="inline-flex shrink-0 items-center justify-center bg-forest px-4 py-2.5 text-sm font-semibold text-white hover:bg-forest-deep">
                + Add Author Profile
            </a>
        @endcan
    </div>

    <div class="mt-6 border border-rule bg-white">
        @if ($authors->isEmpty())
            <div class="p-10 text-center text-sm text-muted">
                No author profiles added yet. Only Super Administrators can create and manage public author profiles.
            </div>
        @else
            <div tabindex="0" role="region" aria-label="Blog Authors" class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm">
                    <thead class="border-b border-rule bg-sage text-xs uppercase tracking-wider text-forest">
                        <tr>
                            <th scope="col" class="px-4 py-3">Author</th>
                            <th scope="col" class="px-4 py-3">Role / Description</th>
                            <th scope="col" class="px-4 py-3">Primary Articles</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-rule">
                        @foreach ($authors as $author)
                            <tr class="hover:bg-ivory/40">
                                <th scope="row" class="px-4 py-3.5 font-normal">
                                    <div class="flex items-center gap-3">
                                        @if ($author->photo)
                                            <img src="{{ $author->photo->url() }}" alt="{{ $author->name }}" class="h-10 w-10 shrink-0 rounded-full object-cover bg-sage">
                                        @else
                                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-forest text-xs font-bold text-gold">
                                                {{ strtoupper(substr($author->name, 0, 2)) }}
                                            </span>
                                        @endif
                                        <div>
                                            <p class="font-semibold text-forest">{{ $author->name }}</p>
                                            <p class="text-xs text-muted">/blog/author/{{ $author->slug }}</p>
                                        </div>
                                    </div>
                                </th>
                                <td class="px-4 py-3.5 text-muted">{{ $author->role_title ?: '—' }}</td>
                                <td class="px-4 py-3.5 font-medium text-forest">{{ $author->primary_posts_count }}</td>
                                <td class="px-4 py-3.5">
                                    @if ($author->is_active)
                                        <span class="bg-gold-soft px-2.5 py-0.5 text-xs font-semibold text-forest">Active</span>
                                    @else
                                        <span class="bg-sage px-2.5 py-0.5 text-xs font-semibold text-muted">Inactive</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <div class="inline-flex gap-2">
                                        @can('update', $author)
                                            <a href="{{ route('admin.blog.authors.edit', $author) }}" class="border border-forest px-3 py-1 text-xs font-semibold text-forest hover:bg-forest hover:text-white">
                                                Edit
                                            </a>
                                        @endcan
                                        @can('delete', $author)
                                            <form action="{{ route('admin.blog.authors.destroy', $author) }}" method="POST" onsubmit="return confirm('Delete this author profile?');">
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
                {{ $authors->links() }}
            </div>
        @endif
    </div>
@endsection

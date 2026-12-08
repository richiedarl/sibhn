@extends('layouts.admin')

@section('title', 'Blog Tags')
@section('page_title', 'Blog Tags')

@section('content')
    @include('admin.blog._nav')

    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <p class="text-sm text-muted">
            Topic tags help readers discover related SIBHN articles across programmes and field updates.
        </p>
        <a href="{{ route('admin.blog.tags.create') }}" class="inline-flex shrink-0 items-center justify-center bg-forest px-4 py-2.5 text-sm font-semibold text-white hover:bg-forest-deep">
            + Add Tag
        </a>
    </div>

    <div class="mt-6 border border-rule bg-white">
        @if ($tags->isEmpty())
            <div class="p-10 text-center text-sm text-muted">
                No tags added yet.
            </div>
        @else
            <div tabindex="0" role="region" aria-label="Blog Tags" class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm">
                    <thead class="border-b border-rule bg-sage text-xs uppercase tracking-wider text-forest">
                        <tr>
                            <th scope="col" class="px-4 py-3">Tag</th>
                            <th scope="col" class="px-4 py-3">Description</th>
                            <th scope="col" class="px-4 py-3">Articles</th>
                            <th scope="col" class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-rule">
                        @foreach ($tags as $tag)
                            <tr class="hover:bg-ivory/40">
                                <th scope="row" class="px-4 py-3.5 font-normal">
                                    <p class="font-semibold text-forest">#{{ $tag->name }}</p>
                                    <p class="text-xs text-muted">/blog/tag/{{ $tag->slug }}</p>
                                </th>
                                <td class="px-4 py-3.5 text-muted">{{ $tag->description ?: '—' }}</td>
                                <td class="px-4 py-3.5 font-medium text-forest">{{ $tag->posts_count }}</td>
                                <td class="px-4 py-3.5 text-right">
                                    <div class="inline-flex gap-2">
                                        <a href="{{ route('admin.blog.tags.edit', $tag) }}" class="border border-forest px-3 py-1 text-xs font-semibold text-forest hover:bg-forest hover:text-white">
                                            Edit
                                        </a>
                                        @can('delete', $tag)
                                            <form action="{{ route('admin.blog.tags.destroy', $tag) }}" method="POST" onsubmit="return confirm('Delete this tag?');">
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
                {{ $tags->links() }}
            </div>
        @endif
    </div>
@endsection

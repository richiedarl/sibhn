<nav aria-label="Blog CMS Sections" class="mb-6 flex flex-wrap items-center gap-2 border-b border-rule pb-4 text-sm">
    <a
        href="{{ route('admin.blog.posts.index') }}"
        @class([
            'px-3.5 py-2 font-semibold transition-colors',
            'bg-forest text-white' => request()->routeIs('admin.blog.posts.*'),
            'border border-rule bg-white text-forest hover:border-forest' => ! request()->routeIs('admin.blog.posts.*'),
        ])
    >
        Articles
    </a>
    <a
        href="{{ route('admin.blog.categories.index') }}"
        @class([
            'px-3.5 py-2 font-semibold transition-colors',
            'bg-forest text-white' => request()->routeIs('admin.blog.categories.*'),
            'border border-rule bg-white text-forest hover:border-forest' => ! request()->routeIs('admin.blog.categories.*'),
        ])
    >
        Categories
    </a>
    <a
        href="{{ route('admin.blog.tags.index') }}"
        @class([
            'px-3.5 py-2 font-semibold transition-colors',
            'bg-forest text-white' => request()->routeIs('admin.blog.tags.*'),
            'border border-rule bg-white text-forest hover:border-forest' => ! request()->routeIs('admin.blog.tags.*'),
        ])
    >
        Tags
    </a>
    <a
        href="{{ route('admin.blog.authors.index') }}"
        @class([
            'px-3.5 py-2 font-semibold transition-colors',
            'bg-forest text-white' => request()->routeIs('admin.blog.authors.*'),
            'border border-rule bg-white text-forest hover:border-forest' => ! request()->routeIs('admin.blog.authors.*'),
        ])
    >
        Authors
    </a>
</nav>

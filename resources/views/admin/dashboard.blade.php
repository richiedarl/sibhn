@extends('layouts.admin')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard Overview')

@section('content')
    {{-- Overview Metrics --}}
    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
        <a href="{{ route('admin.programmes.index') }}" class="border border-rule bg-white p-5 transition-colors hover:border-forest">
            <p class="eyebrow text-muted">Programmes</p>
            <p class="mt-2 text-3xl font-bold text-forest">{{ $stats['total_programmes'] }}</p>
            <p class="mt-1 text-xs text-muted">{{ $stats['published_programmes'] }} published publicly</p>
        </a>

        <a href="{{ route('admin.stories.index', ['filter' => 'published']) }}" class="border border-rule bg-white p-5 transition-colors hover:border-forest">
            <p class="eyebrow text-muted">Published Stories</p>
            <p class="mt-2 text-3xl font-bold text-forest">{{ $stats['published_stories'] }}</p>
            <p class="mt-1 text-xs text-muted">Live on Stories &amp; Updates</p>
        </a>

        <a href="{{ route('admin.stories.index', ['filter' => 'draft']) }}" class="border border-rule bg-white p-5 transition-colors hover:border-forest">
            <p class="eyebrow text-muted">Draft Stories</p>
            <p class="mt-2 text-3xl font-bold text-gold-deep">{{ $stats['draft_stories'] }}</p>
            <p class="mt-1 text-xs text-muted">Unpublished drafts</p>
        </a>

        <a href="{{ route('admin.blog.posts.index') }}" class="border border-rule bg-white p-5 transition-colors hover:border-forest">
            <p class="eyebrow text-muted">Blog Articles</p>
            <p class="mt-2 text-3xl font-bold text-forest">{{ $stats['published_articles'] }}</p>
            <p class="mt-1 text-xs text-muted">{{ $stats['pending_review_articles'] }} pending review</p>
        </a>

        <a href="{{ route('admin.impact.index') }}" class="border border-rule bg-white p-5 transition-colors hover:border-forest">
            <p class="eyebrow text-muted">Impact Records</p>
            <p class="mt-2 text-3xl font-bold text-forest">{{ $stats['impact_records'] }}</p>
            <p class="mt-1 text-xs text-muted">Timeline &amp; justice records</p>
        </a>

        <a href="{{ route('admin.videos.index') }}" class="border border-rule bg-white p-5 transition-colors hover:border-forest">
            <p class="eyebrow text-muted">Videos</p>
            <p class="mt-2 text-3xl font-bold text-forest">{{ $stats['total_videos'] }}</p>
            <p class="mt-1 text-xs text-muted">{{ $stats['published_videos'] }} published</p>
        </a>

        <a href="{{ route('admin.inquiries.index', ['status' => 'unread']) }}" class="border border-rule bg-white p-5 transition-colors hover:border-forest">
            <p class="eyebrow text-muted">Unread Inquiries</p>
            <p class="mt-2 text-3xl font-bold {{ $stats['unread_inquiries'] > 0 ? 'text-[#b42318]' : 'text-forest' }}">
                {{ $stats['unread_inquiries'] }}
            </p>
            <p class="mt-1 text-xs text-muted">From public contact form</p>
        </a>
    </div>

    {{-- Quick Actions --}}
    <div class="mt-8 border border-rule bg-white p-6">
        <h2 class="text-sm font-bold uppercase tracking-wider text-forest">Quick Actions</h2>
        <div class="mt-4 flex flex-wrap gap-3">
            <a href="{{ route('admin.blog.posts.create') }}" class="bg-forest px-4 py-2.5 text-sm font-semibold text-white hover:bg-forest-deep">
                + Write Blog Article
            </a>
            <a href="{{ route('admin.stories.create') }}" class="border border-forest bg-white px-4 py-2.5 text-sm font-semibold text-forest hover:bg-forest hover:text-white">
                + New Story / Update
            </a>
            <a href="{{ route('admin.videos.create') }}" class="border border-forest bg-white px-4 py-2.5 text-sm font-semibold text-forest hover:bg-forest hover:text-white">
                + Add Video
            </a>
            <a href="{{ route('admin.impact.create') }}" class="border border-forest px-4 py-2.5 text-sm font-semibold text-forest hover:bg-forest hover:text-white">
                + Add Impact Record
            </a>
            <a href="{{ route('admin.media.index') }}" class="border border-rule bg-ivory px-4 py-2.5 text-sm font-semibold text-ink hover:border-forest">
                Upload Media ({{ $stats['media_count'] }})
            </a>
            @can('manage-settings')
                <a href="{{ route('admin.settings.edit') }}" class="border border-rule bg-ivory px-4 py-2.5 text-sm font-semibold text-ink hover:border-forest">
                    Website Settings
                </a>
            @endcan
            @can('manage-users')
                <a href="{{ route('admin.users.create') }}" class="border border-gold-deep bg-gold-soft/40 px-4 py-2.5 text-sm font-semibold text-forest hover:bg-gold-soft">
                    + Add Administrator
                </a>
            @endcan
        </div>
    </div>

    {{-- Recent Activity Grid --}}
    <div class="mt-8 grid gap-8 lg:grid-cols-12">
        <section class="border border-rule bg-white p-6 lg:col-span-7">
            <div class="flex items-center justify-between border-b border-rule pb-4">
                <h2 class="text-base font-bold text-forest">Recent Stories &amp; Updates</h2>
                <a href="{{ route('admin.stories.index') }}" class="text-xs font-semibold text-forest hover:underline">View all</a>
            </div>
            @if ($recentStories->isEmpty())
                <p class="py-6 text-sm text-muted">No stories have been created yet.</p>
            @else
                <ul class="divide-y divide-rule">
                    @foreach ($recentStories as $story)
                        <li class="flex items-center justify-between gap-4 py-3.5 text-sm">
                            <div class="min-w-0">
                                <a href="{{ route('admin.stories.edit', $story) }}" class="font-semibold text-forest hover:underline">
                                    {{ $story->title }}
                                </a>
                                <p class="mt-0.5 text-xs text-muted">
                                    {{ $story->programme?->short_title ?? 'Unassigned programme' }} · Updated {{ $story->updated_at?->diffForHumans() }}
                                </p>
                            </div>
                            <span @class([
                                'shrink-0 px-2.5 py-0.5 text-xs font-semibold uppercase tracking-wider',
                                'bg-gold-soft text-forest' => $story->status === 'published',
                                'bg-sage text-muted' => $story->status !== 'published',
                            ])>
                                {{ $story->status }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="border border-rule bg-white p-6 lg:col-span-5">
            <div class="flex items-center justify-between border-b border-rule pb-4">
                <h2 class="text-base font-bold text-forest">Recent Contact Inquiries</h2>
                <a href="{{ route('admin.inquiries.index') }}" class="text-xs font-semibold text-forest hover:underline">View all</a>
            </div>
            @if ($recentInquiries->isEmpty())
                <p class="py-6 text-sm text-muted">No public contact inquiries received yet.</p>
            @else
                <ul class="divide-y divide-rule">
                    @foreach ($recentInquiries as $inquiry)
                        <li class="flex items-center justify-between gap-4 py-3.5 text-sm">
                            <div class="min-w-0">
                                <a href="{{ route('admin.inquiries.show', $inquiry) }}" class="font-semibold text-forest hover:underline">
                                    {{ $inquiry->full_name }}
                                </a>
                                <p class="mt-0.5 truncate text-xs text-muted">{{ $inquiry->subject }}</p>
                            </div>
                            <span @class([
                                'shrink-0 px-2 py-0.5 text-xs font-semibold uppercase',
                                'bg-[#fef3f2] text-[#b42318]' => $inquiry->status === 'unread',
                                'bg-sage text-ink' => $inquiry->status === 'read',
                                'bg-gold-soft text-forest' => $inquiry->status === 'resolved',
                            ])>
                                {{ $inquiry->status }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endsection

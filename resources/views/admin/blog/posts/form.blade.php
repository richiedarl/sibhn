@extends('layouts.admin')

@section('title', $isEdit ? 'Edit Article' : 'Write Article')
@section('page_title', $isEdit ? 'Edit Blog Article' : 'Write New Blog Article')

@section('content')
    @include('admin.blog._nav')

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.blog.posts.index') }}" class="text-sm font-semibold text-forest hover:underline">&larr; Back to Articles</a>

        @if ($isEdit)
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.blog.posts.preview', $post) }}" target="_blank" class="border border-forest bg-white px-3.5 py-2 text-xs font-semibold text-forest hover:bg-forest hover:text-white">
                    Preview Article &rarr;
                </a>
                @if ($post->isPubliclyVisible())
                    <a href="{{ route('blog.show', $post->slug) }}" target="_blank" class="bg-gold px-3.5 py-2 text-xs font-bold text-forest-deep hover:bg-gold-soft">
                        View Live Article &rarr;
                    </a>
                @endif
            </div>
        @endif
    </div>

    @php
        $selectedTags = collect(old('tag_ids', $post->exists ? $post->tags->pluck('id')->all() : []))->map(fn ($id) => (int) $id)->all();
        $selectedContributors = collect(old('contributor_ids', $post->exists ? $post->contributors->pluck('id')->all() : []))->map(fn ($id) => (int) $id)->all();
        $selectedRelated = collect(old('related_post_ids', $post->exists ? $post->manualRelatedPosts->pluck('id')->all() : []))->map(fn ($id) => (int) $id)->all();
        $isSuperAdmin = auth()->user()?->isSuperAdmin() ?? false;
    @endphp

    <form
        action="{{ $isEdit ? route('admin.blog.posts.update', $post) : route('admin.blog.posts.store') }}"
        method="POST"
        enctype="multipart/form-data"
        class="space-y-8"
        x-data="{
            title: @js(old('title', $post->title)),
            slug: @js(old('slug', $post->slug)),
            excerpt: @js(old('excerpt', $post->excerpt)),
            seoTitle: @js(old('seo_title', $post->seo_title)),
            seoDescription: @js(old('seo_description', $post->seo_description)),
            ogTitle: @js(old('og_title', $post->og_title)),
            ogDescription: @js(old('og_description', $post->og_description)),

            categoriesList: @js($categories->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])->values()->all()),
            selectedCategoryId: @js((string) old('category_id', $post->category_id)),
            newCategoryName: '',
            tagsList: @js($tags->map(fn ($t) => ['id' => $t->id, 'name' => $t->name])->values()->all()),
            selectedTagIds: @js($selectedTags),
            newTagName: '',
            taxonomyMessage: '',

            generateSlug() {
                this.slug = (this.title || '')
                    .toLowerCase()
                    .trim()
                    .replace(/[^a-z0-9\s-]/g, '')
                    .replace(/\s+/g, '-')
                    .replace(/-+/g, '-');
            },

            async quickCreateCategory() {
                const name = this.newCategoryName.trim();
                if (!name) return;
                const res = await fetch(@js(route('admin.blog.posts.quick-category')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': @js(csrf_token()),
                    },
                    body: JSON.stringify({ name }),
                });
                const payload = await res.json();
                if (res.ok) {
                    this.categoriesList.push({ id: payload.id, name: payload.name });
                    this.selectedCategoryId = String(payload.id);
                    this.newCategoryName = '';
                    this.taxonomyMessage = 'Category added and selected.';
                } else {
                    this.taxonomyMessage = payload.message || 'Unable to create category.';
                }
            },

            async quickCreateTag() {
                const name = this.newTagName.trim();
                if (!name) return;
                const res = await fetch(@js(route('admin.blog.posts.quick-tag')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': @js(csrf_token()),
                    },
                    body: JSON.stringify({ name }),
                });
                const payload = await res.json();
                if (res.ok) {
                    this.tagsList.push({ id: payload.id, name: payload.name });
                    if (!this.selectedTagIds.includes(payload.id)) {
                        this.selectedTagIds.push(payload.id);
                    }
                    this.newTagName = '';
                    this.taxonomyMessage = 'Tag added and assigned.';
                } else {
                    this.taxonomyMessage = payload.message || 'Unable to create tag.';
                }
            }
        }"
    >
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="grid gap-8 lg:grid-cols-12">
            {{-- Main Content Column --}}
            <div class="space-y-7 lg:col-span-8">
                <section class="space-y-5 border border-rule bg-white p-6">
                    <div class="grid gap-5 sm:grid-cols-12">
                        <div class="sm:col-span-7">
                            <label for="title" class="block text-sm font-semibold text-forest">Article Title *</label>
                            <input type="text" id="title" name="title" x-model="title" required class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
                        </div>

                        <div class="sm:col-span-5">
                            <div class="flex items-center justify-between">
                                <label for="slug" class="block text-sm font-semibold text-forest">URL Slug *</label>
                                <button type="button" @click="generateSlug()" class="text-xs font-semibold text-gold-deep hover:underline">Generate from title</button>
                            </div>
                            <input type="text" id="slug" name="slug" x-model="slug" required class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
                        </div>
                    </div>

                    <div>
                        <label for="excerpt" class="block text-sm font-semibold text-forest">Article Excerpt / Summary</label>
                        <textarea id="excerpt" name="excerpt" x-model="excerpt" rows="3" placeholder="Concise summary shown on blog cards, RSS/SEO fallbacks, and article lead..." class="mt-1.5 w-full border border-rule px-3 py-2 text-sm"></textarea>
                    </div>
                </section>

                {{-- Rich Visual Block Editor --}}
                <section class="border border-rule bg-white p-6">
                    @include('admin.blog.posts.partials._block-editor')
                </section>

                {{-- Featured Image --}}
                <section class="space-y-4 border border-rule bg-white p-6">
                    @include('admin.partials.media-picker', [
                        'mediaItems' => $mediaItems,
                        'selectedId' => $post->featured_media_id,
                        'fieldName' => 'featured_media_id',
                        'label' => 'Featured Article Image',
                    ])

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="featured_image_alt" class="block text-xs font-semibold uppercase tracking-wider text-forest">Featured Image Alternative Text</label>
                            <input type="text" id="featured_image_alt" name="featured_image_alt" value="{{ old('featured_image_alt', $post->featured_image_alt) }}" placeholder="Accessible description of featured image" class="mt-1 min-h-10 w-full border border-rule px-3 py-1.5 text-sm">
                        </div>
                        <div>
                            <label for="featured_image_caption" class="block text-xs font-semibold uppercase tracking-wider text-forest">Featured Image Caption (Optional)</label>
                            <input type="text" id="featured_image_caption" name="featured_image_caption" value="{{ old('featured_image_caption', $post->featured_image_caption) }}" placeholder="Photo caption shown under featured image" class="mt-1 min-h-10 w-full border border-rule px-3 py-1.5 text-sm">
                        </div>
                    </div>
                </section>

                {{-- SEO & Social Sharing Controls + Preview --}}
                <section class="space-y-5 border border-rule bg-white p-6">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-rule pb-3">
                        <h2 class="text-sm font-bold uppercase tracking-wider text-forest">SEO &amp; Social Sharing</h2>
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-forest">
                            <input type="hidden" name="allow_indexing" value="0">
                            <input type="checkbox" name="allow_indexing" value="1" @checked(old('allow_indexing', $post->exists ? $post->allow_indexing : true)) class="h-4 w-4 accent-forest">
                            <span>Allow search engines to index this article</span>
                        </label>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="seo_title" class="block text-xs font-semibold uppercase tracking-wider text-forest">SEO Title</label>
                            <input type="text" id="seo_title" name="seo_title" x-model="seoTitle" placeholder="Defaults to Article Title | SIBHN Blog" class="mt-1 min-h-10 w-full border border-rule px-3 py-1.5 text-sm">
                        </div>
                        <div>
                            <label for="canonical_url" class="block text-xs font-semibold uppercase tracking-wider text-forest">Canonical URL (Optional)</label>
                            <input type="url" id="canonical_url" name="canonical_url" value="{{ old('canonical_url', $post->canonical_url) }}" placeholder="Leave blank for automatic article URL" class="mt-1 min-h-10 w-full border border-rule px-3 py-1.5 text-sm">
                        </div>
                    </div>

                    <div>
                        <label for="seo_description" class="block text-xs font-semibold uppercase tracking-wider text-forest">Meta Description</label>
                        <textarea id="seo_description" name="seo_description" x-model="seoDescription" rows="2" placeholder="Defaults to article excerpt..." class="mt-1 w-full border border-rule px-3 py-2 text-sm"></textarea>
                    </div>

                    <div class="grid gap-4 border-t border-rule pt-4 sm:grid-cols-2">
                        <div>
                            <label for="og_title" class="block text-xs font-semibold uppercase tracking-wider text-forest">Open Graph / Social Title</label>
                            <input type="text" id="og_title" name="og_title" x-model="ogTitle" placeholder="Defaults to SEO / Article Title" class="mt-1 min-h-10 w-full border border-rule px-3 py-1.5 text-sm">
                        </div>
                        <div>
                            <label for="og_description" class="block text-xs font-semibold uppercase tracking-wider text-forest">Open Graph Description</label>
                            <input type="text" id="og_description" name="og_description" x-model="ogDescription" placeholder="Defaults to Meta Description" class="mt-1 min-h-10 w-full border border-rule px-3 py-1.5 text-sm">
                        </div>
                    </div>

                    @include('admin.partials.media-picker', [
                        'mediaItems' => $mediaItems,
                        'selectedId' => $post->og_media_id,
                        'fieldName' => 'og_media_id',
                        'label' => 'Optional Social Share Image (Open Graph — falls back to Featured Image)',
                        'allowUpload' => false,
                    ])

                    {{-- Live Search & Social Card Preview --}}
                    <div class="grid gap-4 border-t border-rule pt-4 sm:grid-cols-2">
                        <div class="border border-rule bg-ivory/40 p-4">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-muted">Search Result Preview</p>
                            <p class="mt-1 truncate text-xs text-forest" x-text="'/blog/' + (slug || 'article-slug')"></p>
                            <p class="mt-0.5 text-sm font-bold text-[#1a0dab]" x-text="seoTitle || title || 'Article Title | SIBHN Blog'"></p>
                            <p class="mt-1 line-clamp-2 text-xs text-muted" x-text="seoDescription || excerpt || 'Article summary appears here for search engines.'"></p>
                        </div>

                        <div class="border border-rule bg-ivory/40 p-4">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-muted">Social Sharing Preview</p>
                            <p class="mt-1 text-[11px] uppercase tracking-wider text-gold-deep">SIBHN</p>
                            <p class="mt-0.5 text-sm font-bold text-forest" x-text="ogTitle || seoTitle || title || 'Article Title'"></p>
                            <p class="mt-1 line-clamp-2 text-xs text-muted" x-text="ogDescription || seoDescription || excerpt || 'Open Graph summary shown when shared on LinkedIn, WhatsApp, X, and Facebook.'"></p>
                        </div>
                    </div>
                </section>
            </div>

            {{-- Editorial Sidebar --}}
            <aside class="space-y-6 lg:col-span-4">
                {{-- Editorial Status, Dates & Actions --}}
                <section class="space-y-4 border border-rule bg-white p-6">
                    <div class="flex items-center justify-between border-b border-rule pb-3">
                        <h2 class="text-sm font-bold uppercase tracking-wider text-forest">Publishing &amp; Workflow</h2>
                        @if ($isEdit)
                            <span class="bg-gold-soft px-2.5 py-0.5 text-xs font-semibold text-forest">{{ $post->statusLabel() }}</span>
                        @endif
                    </div>

                    <div>
                        <label for="status" class="block text-xs font-semibold uppercase tracking-wider text-forest">Editorial Status</label>
                        <select id="status" name="status" class="mt-1 min-h-10 w-full border border-rule bg-white px-3 py-1.5 text-sm">
                            <option value="draft" @selected(old('status', $post->status) === 'draft')>Draft</option>
                            <option value="pending_review" @selected(old('status', $post->status) === 'pending_review')>Pending Review</option>
                            @if ($isSuperAdmin)
                                <option value="approved" @selected(old('status', $post->status) === 'approved')>Approved</option>
                                <option value="scheduled" @selected(old('status', $post->status) === 'scheduled')>Scheduled</option>
                                <option value="published" @selected(old('status', $post->status) === 'published')>Published</option>
                            @endif
                        </select>
                        @unless ($isSuperAdmin)
                            <p class="mt-1 text-[11px] text-muted">Content Editors save Drafts or submit for Super Administrator review and publication.</p>
                        @endunless
                    </div>

                    @if ($isSuperAdmin)
                        <div>
                            <label for="scheduled_for" class="block text-xs font-semibold uppercase tracking-wider text-forest">Schedule Publication Time</label>
                            <input type="datetime-local" id="scheduled_for" name="scheduled_for" value="{{ old('scheduled_for', $post->scheduled_for?->format('Y-m-d\TH:i')) }}" class="mt-1 min-h-10 w-full border border-rule px-3 py-1.5 text-sm">
                        </div>

                        <div>
                            <label for="published_at" class="block text-xs font-semibold uppercase tracking-wider text-forest">Publication Date</label>
                            <input type="datetime-local" id="published_at" name="published_at" value="{{ old('published_at', $post->published_at?->format('Y-m-d\TH:i')) }}" class="mt-1 min-h-10 w-full border border-rule px-3 py-1.5 text-sm">
                        </div>
                    @endif

                    <div>
                        <label for="content_updated_at" class="block text-xs font-semibold uppercase tracking-wider text-forest">Last Updated Date (Optional)</label>
                        <input type="datetime-local" id="content_updated_at" name="content_updated_at" value="{{ old('content_updated_at', $post->content_updated_at?->format('Y-m-d\TH:i')) }}" class="mt-1 min-h-10 w-full border border-rule px-3 py-1.5 text-sm">
                    </div>

                    @if ($isSuperAdmin)
                        <label class="inline-flex items-center gap-2 text-sm font-semibold text-forest">
                            <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $post->is_featured)) class="h-4 w-4 accent-forest">
                            <span>Feature this article</span>
                        </label>
                    @endif

                    <div class="space-y-2 border-t border-rule pt-4">
                        <button type="submit" name="workflow_action" value="" class="w-full bg-forest px-4 py-2.5 text-sm font-semibold text-white hover:bg-forest-deep">
                            {{ $isEdit ? 'Save Changes' : 'Save Article' }}
                        </button>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="submit" name="workflow_action" value="save_draft" class="border border-rule bg-ivory px-3 py-2 text-xs font-semibold text-ink hover:border-forest">
                                Save Draft
                            </button>
                            <button type="submit" name="workflow_action" value="submit_review" class="border border-gold-deep bg-gold-soft/40 px-3 py-2 text-xs font-semibold text-forest hover:bg-gold-soft">
                                Submit for Review
                            </button>
                        </div>
                        @if ($isSuperAdmin)
                            <div class="grid grid-cols-2 gap-2">
                                <button type="submit" name="workflow_action" value="approve" class="border border-forest px-3 py-2 text-xs font-semibold text-forest hover:bg-forest hover:text-white">
                                    Approve
                                </button>
                                <button type="submit" name="workflow_action" value="publish" class="bg-gold px-3 py-2 text-xs font-bold text-forest-deep hover:bg-gold-soft">
                                    Publish Now
                                </button>
                            </div>
                        @endif
                    </div>
                </section>

                {{-- Category & Tags --}}
                <section class="space-y-4 border border-rule bg-white p-6">
                    <h2 class="border-b border-rule pb-2 text-sm font-bold uppercase tracking-wider text-forest">Category &amp; Tags</h2>

                    <div>
                        <label for="category_id" class="block text-xs font-semibold uppercase tracking-wider text-forest">Category</label>
                        <select id="category_id" name="category_id" x-model="selectedCategoryId" class="mt-1 min-h-10 w-full border border-rule bg-white px-3 py-1.5 text-sm">
                            <option value="">-- Uncategorised --</option>
                            <template x-for="cat in categoriesList" :key="cat.id">
                                <option :value="String(cat.id)" x-text="cat.name"></option>
                            </template>
                        </select>
                        <div class="mt-2 flex gap-2">
                            <input type="text" x-model="newCategoryName" placeholder="Quick add category..." class="min-h-8 flex-1 border border-rule px-2.5 py-1 text-xs">
                            <button type="button" @click="quickCreateCategory()" class="border border-forest px-2.5 py-1 text-xs font-semibold text-forest hover:bg-forest hover:text-white">+ Add</button>
                        </div>
                    </div>

                    <div class="border-t border-rule pt-3">
                        <p class="text-xs font-semibold uppercase tracking-wider text-forest">Tags</p>
                        <div class="mt-2 max-h-40 space-y-1.5 overflow-y-auto border border-rule bg-ivory/30 p-3">
                            <template x-for="tag in tagsList" :key="tag.id">
                                <label class="flex items-center gap-2 text-xs text-ink">
                                    <input type="checkbox" name="tag_ids[]" :value="tag.id" x-model="selectedTagIds" class="accent-forest">
                                    <span x-text="tag.name"></span>
                                </label>
                            </template>
                        </div>
                        <div class="mt-2 flex gap-2">
                            <input type="text" x-model="newTagName" placeholder="Quick add tag..." class="min-h-8 flex-1 border border-rule px-2.5 py-1 text-xs">
                            <button type="button" @click="quickCreateTag()" class="border border-forest px-2.5 py-1 text-xs font-semibold text-forest hover:bg-forest hover:text-white">+ Add</button>
                        </div>
                        <p x-show="taxonomyMessage" x-text="taxonomyMessage" class="mt-1.5 text-xs font-medium text-forest"></p>
                    </div>
                </section>

                {{-- Authors, Contributors, Programme & Related Articles --}}
                <section class="space-y-4 border border-rule bg-white p-6">
                    <h2 class="border-b border-rule pb-2 text-sm font-bold uppercase tracking-wider text-forest">Authors &amp; Associations</h2>

                    <div>
                        <label for="primary_author_id" class="block text-xs font-semibold uppercase tracking-wider text-forest">Primary Author</label>
                        <select id="primary_author_id" name="primary_author_id" class="mt-1 min-h-10 w-full border border-rule bg-white px-3 py-1.5 text-sm">
                            <option value="">-- Organisational / Unassigned --</option>
                            @foreach ($authors as $author)
                                <option value="{{ $author->id }}" @selected((string) old('primary_author_id', $post->primary_author_id) === (string) $author->id)>
                                    {{ $author->name }}{{ ! $author->is_active ? ' (Inactive)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-forest">Contributors (Optional)</p>
                        <div class="mt-1.5 max-h-36 space-y-1.5 overflow-y-auto border border-rule bg-ivory/30 p-3">
                            @foreach ($authors as $author)
                                <label class="flex items-center gap-2 text-xs text-ink">
                                    <input type="checkbox" name="contributor_ids[]" value="{{ $author->id }}" @checked(in_array($author->id, $selectedContributors, true)) class="accent-forest">
                                    <span>{{ $author->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label for="programme_id" class="block text-xs font-semibold uppercase tracking-wider text-forest">Related Programme (Optional)</label>
                        <select id="programme_id" name="programme_id" class="mt-1 min-h-10 w-full border border-rule bg-white px-3 py-1.5 text-sm">
                            <option value="">-- None --</option>
                            @foreach ($programmes as $programme)
                                <option value="{{ $programme->id }}" @selected((string) old('programme_id', $post->programme_id) === (string) $programme->id)>
                                    {{ $programme->title }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-forest">Manual Related Articles (Optional)</p>
                        <div class="mt-1.5 max-h-36 space-y-1.5 overflow-y-auto border border-rule bg-ivory/30 p-3">
                            @foreach ($relatedCandidates as $candidate)
                                <label class="flex items-center gap-2 text-xs text-ink">
                                    <input type="checkbox" name="related_post_ids[]" value="{{ $candidate->id }}" @checked(in_array($candidate->id, $selectedRelated, true)) class="accent-forest">
                                    <span class="truncate">{{ $candidate->title }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </section>
            </aside>
        </div>
    </form>

    {{-- Audit Log & Standalone Workflow Controls for Existing Articles --}}
    @if ($isEdit && $post->auditLogs->isNotEmpty())
        <section class="mt-8 border border-rule bg-white p-6">
            <h2 class="border-b border-rule pb-3 text-sm font-bold uppercase tracking-wider text-forest">Editorial Audit Trail</h2>
            <ul class="mt-3 divide-y divide-rule text-xs">
                @foreach ($post->auditLogs->take(15) as $log)
                    <li class="flex flex-wrap items-center justify-between gap-2 py-2.5">
                        <div>
                            <span class="font-semibold uppercase text-forest">{{ str_replace('_', ' ', $log->action) }}</span>
                            @if ($log->from_status || $log->to_status)
                                <span class="text-muted">({{ $log->from_status ?: 'none' }} &rarr; {{ $log->to_status ?: 'none' }})</span>
                            @endif
                            @if ($log->notes)
                                <span class="text-ink"> — {{ $log->notes }}</span>
                            @endif
                        </div>
                        <div class="text-muted">
                            {{ $log->user?->name ?? 'System Scheduler' }} · {{ $log->created_at?->format('j M Y H:i') }}
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
@endsection

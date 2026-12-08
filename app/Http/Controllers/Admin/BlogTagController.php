<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogTag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BlogTagController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', BlogTag::class);

        return view('admin.blog.tags.index', [
            'tags' => BlogTag::query()->withCount('posts')->ordered()->paginate(25),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', BlogTag::class);

        return view('admin.blog.tags.form', [
            'tag' => new BlogTag,
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', BlogTag::class);

        $validated = $this->validateTag($request);

        $tag = BlogTag::query()->create([
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'description' => ($validated['description'] ?? null) ?: null,
        ]);

        return redirect()
            ->route('admin.blog.tags.index')
            ->with('status', "Tag \"{$tag->name}\" created.");
    }

    public function edit(BlogTag $tag): View
    {
        Gate::authorize('update', $tag);

        return view('admin.blog.tags.form', [
            'tag' => $tag,
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, BlogTag $tag): RedirectResponse
    {
        Gate::authorize('update', $tag);

        $validated = $this->validateTag($request, $tag);

        $tag->update([
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'description' => ($validated['description'] ?? null) ?: null,
        ]);

        return redirect()
            ->route('admin.blog.tags.index')
            ->with('status', "Tag \"{$tag->name}\" updated.");
    }

    public function destroy(BlogTag $tag): RedirectResponse
    {
        Gate::authorize('delete', $tag);

        $name = $tag->name;
        $tag->delete();

        return redirect()
            ->route('admin.blog.tags.index')
            ->with('status', "Tag \"{$name}\" deleted.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateTag(Request $request, ?BlogTag $existing = null): array
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('name'))]);

        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => [
                'required',
                'string',
                'max:120',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('blog_tags', 'slug')->ignore($existing?->id),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BlogCategoryController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', BlogCategory::class);

        $categories = BlogCategory::query()
            ->with('parent')
            ->withCount('posts')
            ->ordered()
            ->paginate(20);

        return view('admin.blog.categories.index', [
            'categories' => $categories,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', BlogCategory::class);

        return view('admin.blog.categories.form', [
            'category' => new BlogCategory([
                'is_active' => true,
                'sort_order' => ((int) BlogCategory::query()->max('sort_order')) + 1,
            ]),
            'parentOptions' => BlogCategory::query()->ordered()->get(),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', BlogCategory::class);

        $validated = $this->validateCategory($request);

        $category = BlogCategory::query()->create([
            'parent_id' => ($validated['parent_id'] ?? null) ?: null,
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'description' => ($validated['description'] ?? null) ?: null,
            'seo_title' => ($validated['seo_title'] ?? null) ?: null,
            'seo_description' => ($validated['seo_description'] ?? null) ?: null,
            'is_active' => $request->boolean('is_active'),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);

        return redirect()
            ->route('admin.blog.categories.index')
            ->with('status', "Category \"{$category->name}\" created.");
    }

    public function edit(BlogCategory $category): View
    {
        Gate::authorize('update', $category);

        return view('admin.blog.categories.form', [
            'category' => $category,
            'parentOptions' => BlogCategory::query()->where('id', '!=', $category->id)->ordered()->get(),
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, BlogCategory $category): RedirectResponse
    {
        Gate::authorize('update', $category);

        $validated = $this->validateCategory($request, $category);

        $category->update([
            'parent_id' => ($validated['parent_id'] ?? null) ?: null,
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'description' => ($validated['description'] ?? null) ?: null,
            'seo_title' => ($validated['seo_title'] ?? null) ?: null,
            'seo_description' => ($validated['seo_description'] ?? null) ?: null,
            'is_active' => $request->boolean('is_active'),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);

        return redirect()
            ->route('admin.blog.categories.index')
            ->with('status', "Category \"{$category->name}\" updated.");
    }

    public function destroy(BlogCategory $category): RedirectResponse
    {
        Gate::authorize('delete', $category);

        $name = $category->name;
        $category->delete();

        return redirect()
            ->route('admin.blog.categories.index')
            ->with('status', "Category \"{$name}\" removed. Existing articles remain intact.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateCategory(Request $request, ?BlogCategory $existing = null): array
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('name'))]);

        $parentRules = ['nullable', 'integer', 'exists:blog_categories,id'];
        if ($existing !== null) {
            $excludedIds = array_merge([$existing->id], $existing->children()->pluck('id')->all());
            $parentRules[] = Rule::notIn($excludedIds);
        }

        return $request->validate([
            'parent_id' => $parentRules,
            'name' => ['required', 'string', 'max:120'],
            'slug' => [
                'required',
                'string',
                'max:140',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('blog_categories', 'slug')->ignore($existing?->id),
            ],
            'description' => ['nullable', 'string', 'max:1500'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
        ]);
    }
}

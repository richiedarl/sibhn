<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogAuthor;
use App\Models\Media;
use App\Support\MediaUploadHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BlogAuthorController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', BlogAuthor::class);

        $authors = BlogAuthor::query()
            ->with('photo')
            ->withCount('primaryPosts')
            ->ordered()
            ->paginate(20);

        return view('admin.blog.authors.index', [
            'authors' => $authors,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', BlogAuthor::class);

        return view('admin.blog.authors.form', [
            'author' => new BlogAuthor(['is_active' => true]),
            'mediaItems' => Media::query()->latest()->get(),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', BlogAuthor::class);

        $validated = $this->validateAuthor($request);
        $mediaId = $this->resolveMediaId($request, $validated);

        $author = BlogAuthor::query()->create([
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'role_title' => ($validated['role_title'] ?? null) ?: null,
            'bio' => ($validated['bio'] ?? null) ?: null,
            'media_id' => $mediaId,
            'website_url' => ($validated['website_url'] ?? null) ?: null,
            'social_links' => $this->cleanSocialLinks($validated),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('admin.blog.authors.index')
            ->with('status', "Author profile \"{$author->name}\" created.");
    }

    public function edit(BlogAuthor $author): View
    {
        Gate::authorize('update', $author);

        return view('admin.blog.authors.form', [
            'author' => $author->load('photo'),
            'mediaItems' => Media::query()->latest()->get(),
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, BlogAuthor $author): RedirectResponse
    {
        Gate::authorize('update', $author);

        $validated = $this->validateAuthor($request, $author);
        $mediaId = $this->resolveMediaId($request, $validated);

        $author->update([
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'role_title' => ($validated['role_title'] ?? null) ?: null,
            'bio' => ($validated['bio'] ?? null) ?: null,
            'media_id' => $mediaId,
            'website_url' => ($validated['website_url'] ?? null) ?: null,
            'social_links' => $this->cleanSocialLinks($validated),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('admin.blog.authors.index')
            ->with('status', "Author profile \"{$author->name}\" updated.");
    }

    public function destroy(BlogAuthor $author): RedirectResponse
    {
        Gate::authorize('delete', $author);

        $name = $author->name;
        $author->delete();

        return redirect()
            ->route('admin.blog.authors.index')
            ->with('status', "Author profile \"{$name}\" deleted.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateAuthor(Request $request, ?BlogAuthor $existing = null): array
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('name'))]);

        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => [
                'required',
                'string',
                'max:170',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('blog_authors', 'slug')->ignore($existing?->id),
            ],
            'role_title' => ['nullable', 'string', 'max:160'],
            'bio' => ['nullable', 'string', 'max:2500'],
            'media_id' => ['nullable', 'integer', 'exists:media,id'],
            'image_upload' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:4096'],
            'image_alt_text' => ['nullable', 'string', 'max:255'],
            'website_url' => ['nullable', 'url', 'max:500'],
            'social_linkedin' => ['nullable', 'url', 'max:500'],
            'social_x' => ['nullable', 'url', 'max:500'],
            'social_facebook' => ['nullable', 'url', 'max:500'],
            'social_instagram' => ['nullable', 'url', 'max:500'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, string>|null
     */
    private function cleanSocialLinks(array $validated): ?array
    {
        $links = array_filter([
            'LinkedIn' => $validated['social_linkedin'] ?? null,
            'X' => $validated['social_x'] ?? null,
            'Facebook' => $validated['social_facebook'] ?? null,
            'Instagram' => $validated['social_instagram'] ?? null,
        ], static fn (?string $url): bool => is_string($url) && trim($url) !== '');

        return $links !== [] ? $links : null;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function resolveMediaId(Request $request, array $validated): ?int
    {
        if ($request->hasFile('image_upload')) {
            $media = MediaUploadHelper::storeImage(
                $request->file('image_upload'),
                ($validated['image_alt_text'] ?? null) ?: ($validated['name'].' portrait'),
                $validated['name'],
                null,
                $request->user()?->id
            );

            return $media->id;
        }

        return ! empty($validated['media_id']) ? (int) $validated['media_id'] : null;
    }
}

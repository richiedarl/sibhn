<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\PublicContentService;
use Illuminate\View\View;

class StoryController extends Controller
{
    public function index(): View
    {
        $stories = PublicContentService::stories();
        $featured = collect($stories)->firstWhere('featured', true) ?? ($stories[0] ?? null);
        $remaining = array_values(array_filter(
            $stories,
            static fn (array $story): bool => $featured === null || $story['slug'] !== $featured['slug']
        ));

        return view('pages.stories.index', [
            'featuredStory' => $featured,
            'stories' => $remaining,
            'storiesVideos' => PublicContentService::videosForStoriesIndex(),
            'storiesGalleryFolders' => PublicContentService::galleryFoldersForStories(),
        ]);
    }

    public function show(string $slug): View
    {
        $story = PublicContentService::findStory($slug);

        abort_if($story === null, 404);

        $programme = null;
        if (! empty($story['programme_slug'])) {
            $resolved = PublicContentService::findProgramme($story['programme_slug']);
            $programme = $resolved['programme'];
        }

        return view('pages.stories.show', [
            'story' => $story,
            'programme' => $programme,
            'relatedStories' => PublicContentService::relatedStories(
                $story['programme_id'] ?? null,
                $story['programme_slug'] ?? null,
                $story['slug'],
                3
            ),
            'storyVideos' => PublicContentService::videosForStoryDetail($story['id'] ?? null),
            'storyGalleryFolders' => PublicContentService::galleryFoldersForStory($story['id'] ?? null),
        ]);
    }
}

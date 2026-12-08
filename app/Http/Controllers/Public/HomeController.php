<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\PublicContentService;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $stories = PublicContentService::stories();
        $programmes = PublicContentService::programmes();
        $ndoruStory = collect($stories)->firstWhere('slug', 'ndoru-womens-empowerment-and-humanitarian-outreach-2025')
            ?? ($stories[0] ?? null);

        return view('pages.home', [
            'organisation' => PublicContentService::organisation(),
            'media' => PublicContentService::mediaDefaults(),
            'programmes' => $programmes,
            'timeline' => PublicContentService::timeline(),
            'justiceIntervention' => PublicContentService::justiceIntervention(),
            'sdgs' => PublicContentService::sdgs(),
            'featuredStory' => $stories[0] ?? null,
            'ndoruStorySlug' => $ndoruStory['slug'] ?? null,
            'homeVideos' => PublicContentService::videosForHome(4),
            'homeGalleryFolders' => PublicContentService::galleryFoldersForHome(),
        ]);
    }
}

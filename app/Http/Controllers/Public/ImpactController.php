<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\PublicContentService;
use Illuminate\View\View;

class ImpactController extends Controller
{
    public function __invoke(): View
    {
        return view('pages.impact', [
            'timeline' => PublicContentService::timeline(),
            'justiceIntervention' => PublicContentService::justiceIntervention(),
            'sdgs' => PublicContentService::sdgs(),
            'media' => PublicContentService::mediaDefaults(),
            'impactVideos' => PublicContentService::videosForImpact(),
            'impactGalleryFolders' => PublicContentService::galleryFoldersForImpact(),
        ]);
    }
}

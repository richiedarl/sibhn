<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\PublicContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProgrammeController extends Controller
{
    public function index(): View
    {
        return view('pages.programmes.index', [
            'programmes' => PublicContentService::programmes(),
            'sdgs' => PublicContentService::sdgs(),
            'programmesVideos' => PublicContentService::videosForProgrammesIndex(),
        ]);
    }

    public function show(string $slug): View|RedirectResponse
    {
        $resolved = PublicContentService::findProgramme($slug);

        if ($resolved['redirect_slug'] !== null) {
            return redirect()->route('programmes.show', $resolved['redirect_slug'], 301);
        }

        $programme = $resolved['programme'];
        abort_if($programme === null, 404);

        $allProgrammes = PublicContentService::programmes();

        return view('pages.programmes.show', [
            'programme' => $programme,
            'relatedStories' => PublicContentService::relatedStories(
                $programme['id'] ?? null,
                $programme['slug'],
                null,
                3
            ),
            'otherProgrammes' => array_values(array_filter(
                $allProgrammes,
                static fn (array $item): bool => $item['slug'] !== $programme['slug']
            )),
            'programmeVideos' => PublicContentService::videosForProgrammeDetail($programme['id'] ?? null),
            'programmeGalleryFolders' => PublicContentService::galleryFoldersForProgramme($programme['id'] ?? null),
        ]);
    }
}

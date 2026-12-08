<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\PublicContentService;
use Illuminate\View\View;

class GalleryController extends Controller
{
    public function __invoke(?string $slug = null): View
    {
        $folders = PublicContentService::galleryFoldersForArchive();
        $initialFolder = 'all';

        if ($slug !== null) {
            $matched = collect($folders)->firstWhere('slug', $slug);
            abort_if($matched === null, 404);
            $initialFolder = $matched['slug'];
        }

        return view('pages.gallery', [
            'galleryFolders' => $folders,
            'initialFolder' => $initialFolder,
        ]);
    }
}

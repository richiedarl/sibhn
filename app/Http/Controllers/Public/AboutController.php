<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\PublicContentService;
use Illuminate\View\View;

class AboutController extends Controller
{
    public function __invoke(): View
    {
        return view('pages.about', [
            'organisation' => PublicContentService::organisation(),
            'media' => PublicContentService::mediaDefaults(),
            'programmesCount' => count(PublicContentService::programmes()),
        ]);
    }
}

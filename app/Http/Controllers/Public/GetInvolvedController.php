<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\PublicContentService;
use Illuminate\View\View;

class GetInvolvedController extends Controller
{
    public function __invoke(): View
    {
        return view('pages.get-involved', [
            'organisation' => PublicContentService::organisation(),
            'media' => PublicContentService::mediaDefaults(),
            'programmes' => PublicContentService::programmes(),
        ]);
    }
}

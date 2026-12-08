<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\ContactInquiry;
use App\Models\ImpactRecord;
use App\Models\Media;
use App\Models\Programme;
use App\Models\Story;
use App\Models\Video;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $stats = [
            'total_programmes' => Programme::query()->count(),
            'published_programmes' => Programme::query()->published()->count(),
            'published_stories' => Story::query()->where('status', Story::STATUS_PUBLISHED)->count(),
            'draft_stories' => Story::query()->where('status', Story::STATUS_DRAFT)->count(),
            'published_articles' => BlogPost::query()->where('status', BlogPost::STATUS_PUBLISHED)->count(),
            'pending_review_articles' => BlogPost::query()->where('status', BlogPost::STATUS_PENDING_REVIEW)->count(),
            'impact_records' => ImpactRecord::query()->count(),
            'published_videos' => Video::query()->published()->count(),
            'total_videos' => Video::query()->count(),
            'unread_inquiries' => ContactInquiry::query()->where('status', ContactInquiry::STATUS_UNREAD)->count(),
            'media_count' => Media::query()->count(),
        ];

        $recentStories = Story::query()
            ->with('programme')
            ->latest('updated_at')
            ->limit(5)
            ->get();

        $recentInquiries = ContactInquiry::query()
            ->latest('created_at')
            ->limit(5)
            ->get();

        $recentProgrammes = Programme::query()
            ->latest('updated_at')
            ->limit(4)
            ->get();

        return view('admin.dashboard', [
            'stats' => $stats,
            'recentStories' => $recentStories,
            'recentInquiries' => $recentInquiries,
            'recentProgrammes' => $recentProgrammes,
        ]);
    }
}

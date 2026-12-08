<?php

namespace App\Providers;

use App\Models\BlogAuthor;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogTag;
use App\Models\ContactInquiry;
use App\Models\GalleryFolder;
use App\Models\ImpactRecord;
use App\Models\Media;
use App\Models\Programme;
use App\Models\Story;
use App\Models\User;
use App\Models\Video;
use App\Policies\BlogAuthorPolicy;
use App\Policies\BlogCategoryPolicy;
use App\Policies\BlogPostPolicy;
use App\Policies\BlogTagPolicy;
use App\Policies\ContactInquiryPolicy;
use App\Policies\GalleryFolderPolicy;
use App\Policies\ImpactRecordPolicy;
use App\Policies\MediaPolicy;
use App\Policies\ProgrammePolicy;
use App\Policies\StoryPolicy;
use App\Policies\UserPolicy;
use App\Policies\VideoPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Programme::class, ProgrammePolicy::class);
        Gate::policy(Story::class, StoryPolicy::class);
        Gate::policy(ImpactRecord::class, ImpactRecordPolicy::class);
        Gate::policy(Media::class, MediaPolicy::class);
        Gate::policy(ContactInquiry::class, ContactInquiryPolicy::class);
        Gate::policy(GalleryFolder::class, GalleryFolderPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Video::class, VideoPolicy::class);
        Gate::policy(BlogPost::class, BlogPostPolicy::class);
        Gate::policy(BlogCategory::class, BlogCategoryPolicy::class);
        Gate::policy(BlogTag::class, BlogTagPolicy::class);
        Gate::policy(BlogAuthor::class, BlogAuthorPolicy::class);

        Gate::define('manage-settings', static fn (User $user): bool => $user->isSuperAdmin());
        Gate::define('manage-users', static fn (User $user): bool => $user->isSuperAdmin());
    }
}

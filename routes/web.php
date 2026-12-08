<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BlogAuthorController;
use App\Http\Controllers\Admin\BlogCategoryController;
use App\Http\Controllers\Admin\BlogPostController;
use App\Http\Controllers\Admin\BlogTagController;
use App\Http\Controllers\Admin\ContactInquiryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GalleryController as AdminGalleryController;
use App\Http\Controllers\Admin\ImpactRecordController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\ProgrammeController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\StoryController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VideoController;
use App\Http\Controllers\Public\AboutController;
use App\Http\Controllers\Public\BlogController as PublicBlogController;
use App\Http\Controllers\Public\ContactController;
use App\Http\Controllers\Public\GalleryController as PublicGalleryController;
use App\Http\Controllers\Public\GetInvolvedController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\ImpactController;
use App\Http\Controllers\Public\ProgrammeController as PublicProgrammeController;
use App\Http\Controllers\Public\SitemapController;
use App\Http\Controllers\Public\StorageController as PublicStorageController;
use App\Http\Controllers\Public\StoryController as PublicStoryController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Website Routes
|--------------------------------------------------------------------------
*/
Route::get('/', HomeController::class)->name('home');
Route::get('/about', AboutController::class)->name('about');

Route::get('/programmes', [PublicProgrammeController::class, 'index'])->name('programmes.index');
Route::get('/programmes/{slug}', [PublicProgrammeController::class, 'show'])->name('programmes.show');

Route::get('/impact', ImpactController::class)->name('impact');

Route::get('/gallery/{slug?}', PublicGalleryController::class)->name('gallery');

Route::get('/stories', [PublicStoryController::class, 'index'])->name('stories.index');
Route::get('/stories/{slug}', [PublicStoryController::class, 'show'])->name('stories.show');

Route::get('/blog', [PublicBlogController::class, 'index'])->name('blog.index');
Route::get('/blog/category/{slug}', [PublicBlogController::class, 'category'])->name('blog.category');
Route::get('/blog/tag/{slug}', [PublicBlogController::class, 'tag'])->name('blog.tag');
Route::get('/blog/author/{slug}', [PublicBlogController::class, 'author'])->name('blog.author');
Route::get('/blog/{slug}', [PublicBlogController::class, 'show'])->name('blog.show');

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

Route::get('/storage/{path}', PublicStorageController::class)
    ->where('path', '.*')
    ->name('storage.fallback');

Route::get('/get-involved', GetInvolvedController::class)->name('get-involved');

Route::get('/contact', [ContactController::class, 'index'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->name('contact.store');

/*
|--------------------------------------------------------------------------
| SIBHN CMS & Admin Routes
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function (): void {
    Route::get('/login', fn () => redirect()->route('admin.login'))->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    });

    Route::middleware(['auth', 'admin'])->group(function (): void {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/', DashboardController::class)->name('dashboard');

        // Programmes Management
        Route::post('/programmes/{programme}/toggle-publish', [ProgrammeController::class, 'togglePublish'])
            ->name('programmes.toggle-publish');
        Route::post('/programmes/{id}/restore', [ProgrammeController::class, 'restore'])
            ->name('programmes.restore');
        Route::resource('programmes', ProgrammeController::class)->except(['show']);

        // Stories & Updates Management
        Route::post('/stories/{story}/toggle-publish', [StoryController::class, 'togglePublish'])
            ->name('stories.toggle-publish');
        Route::post('/stories/{id}/restore', [StoryController::class, 'restore'])
            ->name('stories.restore');
        Route::resource('stories', StoryController::class)->except(['show']);

        // Blog & Publishing CMS
        Route::prefix('blog')->name('blog.')->group(function (): void {
            Route::post('/posts/media-upload', [BlogPostController::class, 'uploadEditorMedia'])
                ->name('posts.media-upload');
            Route::post('/posts/quick-category', [BlogPostController::class, 'quickCreateCategory'])
                ->name('posts.quick-category');
            Route::post('/posts/quick-tag', [BlogPostController::class, 'quickCreateTag'])
                ->name('posts.quick-tag');
            Route::get('/posts/{post}/preview', [BlogPostController::class, 'preview'])
                ->name('posts.preview');
            Route::post('/posts/{post}/submit-review', [BlogPostController::class, 'submitReview'])
                ->name('posts.submit-review');
            Route::post('/posts/{post}/approve', [BlogPostController::class, 'approve'])
                ->name('posts.approve');
            Route::post('/posts/{post}/publish', [BlogPostController::class, 'publish'])
                ->name('posts.publish');
            Route::post('/posts/{post}/schedule', [BlogPostController::class, 'schedule'])
                ->name('posts.schedule');
            Route::post('/posts/{post}/unpublish', [BlogPostController::class, 'unpublish'])
                ->name('posts.unpublish');
            Route::post('/posts/{post}/toggle-feature', [BlogPostController::class, 'toggleFeature'])
                ->name('posts.toggle-feature');
            Route::post('/posts/{post}/duplicate', [BlogPostController::class, 'duplicate'])
                ->name('posts.duplicate');
            Route::post('/posts/{id}/restore', [BlogPostController::class, 'restore'])
                ->name('posts.restore');
            Route::resource('posts', BlogPostController::class)->except(['show']);

            Route::resource('categories', BlogCategoryController::class)->except(['show']);
            Route::resource('tags', BlogTagController::class)->except(['show']);
            Route::resource('authors', BlogAuthorController::class)->except(['show']);
        });

        // Impact Records Management
        Route::post('/impact/{id}/restore', [ImpactRecordController::class, 'restore'])
            ->name('impact.restore');
        Route::resource('impact', ImpactRecordController::class)->except(['show']);

        // Videos Management (YouTube, Google Drive & Direct Video Uploads)
        Route::post('/videos/{video}/toggle-publish', [VideoController::class, 'togglePublish'])
            ->name('videos.toggle-publish');
        Route::post('/videos/{video}/toggle-feature', [VideoController::class, 'toggleFeature'])
            ->name('videos.toggle-feature');
        Route::post('/videos/{id}/restore', [VideoController::class, 'restore'])
            ->name('videos.restore');
        Route::delete('/videos/{id}/force', [VideoController::class, 'forceDestroy'])
            ->name('videos.force-destroy');
        Route::resource('videos', VideoController::class)->except(['show']);

        // Field Galleries (Photo & Video Outreach Folders)
        Route::post('/galleries/{gallery}/sync', [AdminGalleryController::class, 'sync'])
            ->name('galleries.sync');
        Route::patch('/galleries/{gallery}/toggle-publish', [AdminGalleryController::class, 'togglePublish'])
            ->name('galleries.toggle-publish');
        Route::patch('/galleries/{gallery}/items/{item}/toggle-visibility', [AdminGalleryController::class, 'toggleItemVisibility'])
            ->name('galleries.items.toggle-visibility');
        Route::post('/galleries/{id}/restore', [AdminGalleryController::class, 'restore'])
            ->name('galleries.restore');
        Route::resource('galleries', AdminGalleryController::class)->except(['show']);

        // Media Library
        Route::get('/media', [MediaController::class, 'index'])->name('media.index');
        Route::post('/media', [MediaController::class, 'store'])->name('media.store');
        Route::patch('/media/{medium}', [MediaController::class, 'update'])->name('media.update');
        Route::delete('/media/{medium}', [MediaController::class, 'destroy'])->name('media.destroy');

        // Contact Inquiries
        Route::get('/inquiries', [ContactInquiryController::class, 'index'])->name('inquiries.index');
        Route::get('/inquiries/{inquiry}', [ContactInquiryController::class, 'show'])->name('inquiries.show');
        Route::patch('/inquiries/{inquiry}/status', [ContactInquiryController::class, 'updateStatus'])->name('inquiries.status');
        Route::delete('/inquiries/{inquiry}', [ContactInquiryController::class, 'destroy'])->name('inquiries.destroy');

        // Super Administrator Only: Website Settings & Administrator Users
        Route::middleware('can:manage-settings')->group(function (): void {
            Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
            Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
        });

        Route::middleware('can:manage-users')->group(function (): void {
            Route::post('/users/{user}/toggle-active', [UserController::class, 'toggleActive'])
                ->name('users.toggle-active');
            Route::post('/users/{user}/role', [UserController::class, 'updateRole'])
                ->name('users.role');
            Route::resource('users', UserController::class)->except(['show']);
        });
    });
});

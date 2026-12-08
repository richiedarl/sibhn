<?php

use App\Models\GalleryFolder;
use App\Models\GalleryItem;
use App\Models\User;
use App\Services\GallerySyncService;
use App\Support\GoogleDriveFolderParser;
use Database\Seeders\OutreachGallerySeeder;
use Database\Seeders\OutreachMediaSeeder;
use Database\Seeders\SibhnCmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('google drive folder parser validates canonical urls and rejects unsafe links', function (?string $url, ?string $expectedId, ?string $expectedCanonical) {
    $parsed = GoogleDriveFolderParser::parseFolderUrl($url);

    if ($expectedId === null) {
        expect($parsed)->toBeNull();

        return;
    }

    expect($parsed)->not->toBeNull();
    expect($parsed['id'])->toBe($expectedId);
    expect($parsed['canonical_url'])->toBe($expectedCanonical);
})->with([
    'standard folder url' => [
        'https://drive.google.com/drive/folders/1vvqCDEYvAfIl6M2UD4ZGoN_sJ1bvmKKL?usp=sharing',
        '1vvqCDEYvAfIl6M2UD4ZGoN_sJ1bvmKKL',
        'https://drive.google.com/drive/folders/1vvqCDEYvAfIl6M2UD4ZGoN_sJ1bvmKKL',
    ],
    'multi-account folder url' => [
        'https://drive.google.com/drive/u/0/folders/11_eodK6_iylfbMeY21FOuiBvTCynVa9O?usp=drive_link',
        '11_eodK6_iylfbMeY21FOuiBvTCynVa9O',
        'https://drive.google.com/drive/folders/11_eodK6_iylfbMeY21FOuiBvTCynVa9O',
    ],
    'open id url' => [
        'https://drive.google.com/open?id=1OgAcIDQX1FCaUBJVWXCxz-fvI666j2YJ',
        '1OgAcIDQX1FCaUBJVWXCxz-fvI666j2YJ',
        'https://drive.google.com/drive/folders/1OgAcIDQX1FCaUBJVWXCxz-fvI666j2YJ',
    ],
    'reject insecure http' => ['http://drive.google.com/drive/folders/1vvqCDEYvAfIl6M2UD4ZGoN_sJ1bvmKKL', null, null],
    'reject spoofed host' => ['https://drive.google.com.evil.example/drive/folders/1vvqCDEYvAfIl6M2UD4ZGoN_sJ1bvmKKL', null, null],
    'reject file url' => ['https://drive.google.com/file/d/1mBYFUJGsX4XneDe3OyF_eu_Y9xzB2QSZ/view', null, null],
    'reject null' => [null, null, null],
]);

test('google drive folder html parser extracts deduplicated photos and videos', function () {
    $sampleHtml = <<<'HTML'
    <div data-id="1FilePhotoAlpha12345" class="entry"><span aria-label="IMG_001.jpg Image Shared">IMG_001.jpg</span></div>
    <div data-id="1FilePhotoAlpha12345" class="entry"><span aria-label="IMG_001.jpg Image Shared">IMG_001.jpg</span></div>
    <div data-id="1FilePhotoBeta123456" class="entry"><span aria-label="IMG_002.HEIC Image Shared">IMG_002.HEIC</span></div>
    <div data-id="1FileVideoGamma12345" class="entry"><span aria-label="CLIP_01.MOV Video Shared">CLIP_01.MOV</span></div>
    <div data-id="1FileDocIgnore123456" class="entry"><span aria-label="Report.pdf PDF">Report.pdf</span></div>
    HTML;

    $items = GoogleDriveFolderParser::parseFolderHtml($sampleHtml, 'Umuahia 2026 Outreach');

    expect($items)->toHaveCount(3);
    expect($items[0]['media_type'])->toBe(GalleryItem::TYPE_IMAGE);
    expect($items[0]['drive_file_id'])->toBe('1FilePhotoAlpha12345');
    expect($items[1]['media_type'])->toBe(GalleryItem::TYPE_IMAGE);
    expect($items[1]['original_filename'])->toBe('IMG_002.HEIC');
    expect($items[2]['media_type'])->toBe(GalleryItem::TYPE_VIDEO);
    expect($items[2]['embed_url'])->toBe('https://drive.google.com/file/d/1FileVideoGamma12345/preview');
});

test('gallery sync service imports remote google drive folder items idempotently', function () {
    $folder = GalleryFolder::query()->create([
        'name' => '2026 Umuahia Medical Camp',
        'slug' => '2026-umuahia-medical-camp',
        'location' => 'Umuahia North',
        'year' => 2026,
        'source_type' => GalleryFolder::SOURCE_GOOGLE_DRIVE,
        'google_drive_folder_url' => 'https://drive.google.com/drive/folders/1AbCdEfGhIjKlMnOpQrStUvWxYz_Folder99',
        'google_drive_folder_id' => '1AbCdEfGhIjKlMnOpQrStUvWxYz_Folder99',
        'is_published' => true,
        'show_on_impact' => true,
    ]);

    $fakeHtml = <<<'HTML'
    <div data-id="1RemotePhotoOne12345"><span aria-label="OUTREACH_101.JPG Image Shared"></span></div>
    <div data-id="1RemoteVideoTwo12345"><span aria-label="OUTREACH_REEL.mp4 Video Shared"></span></div>
    HTML;

    Http::fake([
        'https://drive.google.com/drive/folders/1AbCdEfGhIjKlMnOpQrStUvWxYz_Folder99' => Http::response($fakeHtml, 200),
    ]);

    $service = app(GallerySyncService::class);
    $first = $service->syncFolder($folder);
    $second = $service->syncFolder($folder->fresh());

    expect($first['ok'])->toBeTrue();
    expect($first['added'])->toBe(2);
    expect($second['added'])->toBe(0);
    expect($folder->items()->count())->toBe(2);
});

test('outreach gallery seeder populates all five folders and public gallery views render cleanly', function () {
    $this->seed(SibhnCmsSeeder::class);
    $this->seed(OutreachMediaSeeder::class);
    $this->seed(OutreachGallerySeeder::class);

    expect(GalleryFolder::query()->count())->toBe(5);
    expect(GalleryItem::query()->where('media_type', GalleryItem::TYPE_IMAGE)->count())->toBe(191);
    expect(GalleryItem::query()->where('media_type', GalleryItem::TYPE_VIDEO)->count())->toBe(31);

    $this->get('/impact')
        ->assertOk()
        ->assertSee('id="impact-gallery"', false)
        ->assertSee('sibhnFieldGallery', false)
        ->assertSee('2024 Imenyi Community Support Outreach')
        ->assertSee('Menstrual Health &amp; Hygiene Sensitisation', false);

    $this->get('/gallery')
        ->assertOk()
        ->assertSee('Outreach Field Gallery &amp; Media Archive', false)
        ->assertSee('2023 Awoja Medical &amp; Humanitarian Outreach', false);

    $this->get('/gallery/2023-awoja')
        ->assertOk()
        ->assertSee('2023 Awoja Medical &amp; Humanitarian Outreach', false);

    $this->get('/programmes/healthcare-and-community-health')
        ->assertOk()
        ->assertSee('Healthcare &amp; Medical Outreach', false)
        ->assertDontSee('&amp;amp;', false);

    $this->get('/gallery/non-existent-folder')->assertNotFound();
});

test('authenticated admin can create a drive-linked gallery folder, sync items, curate item visibility, and archive or restore', function () {
    $admin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN, 'is_active' => true]);
    $guestCheck = $this->get(route('admin.galleries.index'));
    $guestCheck->assertRedirect(route('admin.login'));

    Http::fake([
        'https://drive.google.com/drive/folders/1NewOutreachDriveFolder987654' => Http::response(
            '<div data-id="1SyncedFrameAlpha1234"><span aria-label="COMMUNITY_01.jpg Image Shared"></span></div>'.
            '<div data-id="1SyncedFrameBeta12345"><span aria-label="COMMUNITY_02.jpg Image Shared"></span></div>',
            200
        ),
    ]);

    $createResponse = $this->actingAs($admin)->post(route('admin.galleries.store'), [
        'name' => '2026 Abia Schools Outreach',
        'location' => 'Ikwuano LGA, Abia State',
        'year' => 2026,
        'google_drive_folder_url' => 'https://drive.google.com/drive/folders/1NewOutreachDriveFolder987654?usp=sharing',
        'sync_now' => '1',
        'is_published' => '1',
        'show_on_impact' => '1',
    ]);

    $createResponse->assertSessionHasNoErrors();
    $folder = GalleryFolder::query()->where('slug', '2026-abia-schools-outreach')->firstOrFail();
    $createResponse->assertRedirect(route('admin.galleries.edit', $folder));
    expect($folder->items()->count())->toBe(2);

    $firstItem = $folder->items()->firstOrFail();
    $this->actingAs($admin)
        ->patch(route('admin.galleries.items.toggle-visibility', [$folder, $firstItem]))
        ->assertRedirect();
    expect($firstItem->fresh()->is_visible)->toBeFalse();

    $this->actingAs($admin)
        ->patch(route('admin.galleries.toggle-publish', $folder))
        ->assertRedirect();
    expect($folder->fresh()->is_published)->toBeFalse();

    $this->actingAs($admin)
        ->delete(route('admin.galleries.destroy', $folder))
        ->assertRedirect(route('admin.galleries.index'));
    expect($folder->fresh()->trashed())->toBeTrue();

    $this->actingAs($admin)
        ->post(route('admin.galleries.restore', $folder->id))
        ->assertRedirect(route('admin.galleries.index'));
    expect($folder->fresh()->trashed())->toBeFalse();
});

test('hidden gallery items and unpublished folders are never exposed publicly or in sitemap', function () {
    $folder = GalleryFolder::query()->create([
        'name' => 'Published Outreach Folder',
        'slug' => 'published-outreach-folder',
        'location' => 'Umuahia, Abia State',
        'year' => 2025,
        'source_type' => GalleryFolder::SOURCE_GOOGLE_DRIVE,
        'google_drive_folder_url' => 'https://drive.google.com/drive/folders/1PublicFolderID123456789',
        'google_drive_folder_id' => '1PublicFolderID123456789',
        'is_published' => true,
        'show_on_impact' => true,
    ]);

    GalleryItem::query()->create([
        'gallery_folder_id' => $folder->id,
        'title' => 'Visible Community Frame',
        'original_filename' => 'VISIBLE_01.jpg',
        'media_type' => GalleryItem::TYPE_IMAGE,
        'source_type' => GalleryItem::SOURCE_GOOGLE_DRIVE,
        'drive_file_id' => '1VisibleDriveItemId1234',
        'is_visible' => true,
        'sort_order' => 1,
    ]);

    GalleryItem::query()->create([
        'gallery_folder_id' => $folder->id,
        'title' => 'Secret Curated Hidden Frame',
        'original_filename' => 'HIDDEN_02.jpg',
        'media_type' => GalleryItem::TYPE_IMAGE,
        'source_type' => GalleryItem::SOURCE_GOOGLE_DRIVE,
        'drive_file_id' => '1HiddenDriveItemId5678',
        'is_visible' => false,
        'sort_order' => 2,
    ]);

    $secretFolder = GalleryFolder::query()->create([
        'name' => 'Draft Private Album',
        'slug' => 'draft-private-album',
        'is_published' => false,
        'show_on_impact' => true,
    ]);

    $this->get('/gallery')
        ->assertOk()
        ->assertSee('Visible Community Frame')
        ->assertDontSee('Secret Curated Hidden Frame')
        ->assertDontSee('Draft Private Album');

    $this->get('/gallery/draft-private-album')->assertNotFound();

    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertSee(route('gallery'), false)
        ->assertSee(route('gallery', 'published-outreach-folder'), false)
        ->assertDontSee('draft-private-album', false);

    expect($secretFolder->slug)->toBe('draft-private-album');
});

test('admin gallery form validates invalid google drive folder urls and handles failed or empty syncs transparently', function () {
    $editor = User::factory()->create(['role' => User::ROLE_EDITOR, 'is_active' => true]);

    $this->actingAs($editor)->post(route('admin.galleries.store'), [
        'name' => 'Bad Drive Folder',
        'google_drive_folder_url' => 'https://example.com/not-a-drive-folder',
        'is_published' => '1',
    ])->assertSessionHasErrors('google_drive_folder_url');

    $this->actingAs($editor)->post(route('admin.galleries.store'), [
        'name' => 'Single File Instead Of Folder',
        'google_drive_folder_url' => 'https://drive.google.com/file/d/1SingleFileNotFolderID99/view',
        'is_published' => '1',
    ])->assertSessionHasErrors('google_drive_folder_url');

    $folder = GalleryFolder::query()->create([
        'name' => 'Resync Resilience Folder',
        'slug' => 'resync-resilience-folder',
        'source_type' => GalleryFolder::SOURCE_GOOGLE_DRIVE,
        'google_drive_folder_url' => 'https://drive.google.com/drive/folders/1LockedOrPrivateFolder999',
        'google_drive_folder_id' => '1LockedOrPrivateFolder999',
        'is_published' => true,
    ]);

    GalleryItem::query()->create([
        'gallery_folder_id' => $folder->id,
        'title' => 'Existing Preserved Photo',
        'original_filename' => 'KEEP_ME.jpg',
        'media_type' => GalleryItem::TYPE_IMAGE,
        'source_type' => GalleryItem::SOURCE_GOOGLE_DRIVE,
        'drive_file_id' => '1PreserveExistingItem999',
        'is_visible' => true,
        'sort_order' => 1,
    ]);

    Http::fake([
        'https://drive.google.com/drive/folders/1LockedOrPrivateFolder999' => Http::sequence()
            ->push('Access Denied', 403)
            ->push('<html><body><div>Sign in to continue</div></body></html>', 200),
    ]);

    $this->actingAs($editor)
        ->post(route('admin.galleries.sync', $folder))
        ->assertSessionHas('error');

    expect($folder->fresh()->last_sync_status)->toContain('HTTP 403');
    expect($folder->items()->count())->toBe(1);

    $this->actingAs($editor)
        ->post(route('admin.galleries.sync', $folder))
        ->assertSessionHas('error');

    expect($folder->fresh()->last_sync_status)->toContain('no publicly visible images or videos');
    expect($folder->items()->count())->toBe(1);
});

test('outreach gallery seeder is idempotent when invoked repeatedly and non-privileged users are blocked from admin galleries', function () {
    $this->seed(SibhnCmsSeeder::class);
    $this->seed(OutreachMediaSeeder::class);
    $this->seed(OutreachGallerySeeder::class);
    $this->seed(OutreachGallerySeeder::class);

    expect(GalleryFolder::query()->count())->toBe(5);
    expect(GalleryItem::query()->count())->toBe(222);

    $unauthorized = User::factory()->create(['role' => 'viewer', 'is_active' => true]);
    $this->actingAs($unauthorized)
        ->get(route('admin.galleries.index'))
        ->assertRedirect(route('admin.login'));

    $inactiveEditor = User::factory()->create(['role' => User::ROLE_EDITOR, 'is_active' => false]);
    $this->actingAs($inactiveEditor)
        ->get(route('admin.galleries.index'))
        ->assertRedirect(route('admin.login'));
});

test('shared hosting public storage fallback route serves existing storage images and blocks traversal', function () {
    $this->get('/storage/gallery/2024-imenyi/IMG_4466.jpg')
        ->assertOk()
        ->assertHeader('Cache-Control');

    $this->get('/storage/.gitignore')->assertNotFound();
    $this->get('/storage/../../.env')->assertNotFound();
    $this->get('/storage/non-existent-file.jpg')->assertNotFound();
});

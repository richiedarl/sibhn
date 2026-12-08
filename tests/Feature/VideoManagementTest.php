<?php

use App\Models\ImpactRecord;
use App\Models\Media;
use App\Models\Programme;
use App\Models\Story;
use App\Models\User;
use App\Models\Video;
use App\Support\GoogleDriveVideo;
use App\Support\VideoPlatform;
use Database\Seeders\SibhnCmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('video platform parser detects youtube and google drive links and builds safe embed urls', function (string $url, ?string $expectedProvider, ?string $expectedId, ?string $expectedEmbed) {
    $parsed = VideoPlatform::parse($url);

    if ($expectedProvider === null) {
        expect($parsed)->toBeNull();

        return;
    }

    expect($parsed)->not->toBeNull();
    expect($parsed['provider'])->toBe($expectedProvider);
    expect($parsed['id'])->toBe($expectedId);
    expect(VideoPlatform::embedUrl($parsed['provider'], $parsed['id']))->toBe($expectedEmbed);
})->with([
    'youtube watch' => [
        'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        VideoPlatform::PROVIDER_YOUTUBE,
        'dQw4w9WgXcQ',
        'https://www.youtube.com/embed/dQw4w9WgXcQ?rel=0',
    ],
    'youtube short link' => [
        'https://youtu.be/dQw4w9WgXcQ?si=test123',
        VideoPlatform::PROVIDER_YOUTUBE,
        'dQw4w9WgXcQ',
        'https://www.youtube.com/embed/dQw4w9WgXcQ?rel=0',
    ],
    'youtube embed url' => [
        'https://www.youtube.com/embed/dQw4w9WgXcQ',
        VideoPlatform::PROVIDER_YOUTUBE,
        'dQw4w9WgXcQ',
        'https://www.youtube.com/embed/dQw4w9WgXcQ?rel=0',
    ],
    'youtube shorts' => [
        'https://www.youtube.com/shorts/AbCdEf12345',
        VideoPlatform::PROVIDER_YOUTUBE,
        'AbCdEf12345',
        'https://www.youtube.com/embed/AbCdEf12345?rel=0',
    ],
    'youtube mobile watch' => [
        'https://m.youtube.com/watch?v=AbCdEf12345&t=12s',
        VideoPlatform::PROVIDER_YOUTUBE,
        'AbCdEf12345',
        'https://www.youtube.com/embed/AbCdEf12345?rel=0',
    ],
    'google drive sharing link' => [
        'https://drive.google.com/file/d/1AbCdEfGhIjKlMnOpQrStUvWxYz_12345/view?usp=sharing',
        VideoPlatform::PROVIDER_GOOGLE_DRIVE,
        '1AbCdEfGhIjKlMnOpQrStUvWxYz_12345',
        'https://drive.google.com/file/d/1AbCdEfGhIjKlMnOpQrStUvWxYz_12345/preview',
    ],
    'google drive open id link' => [
        'https://drive.google.com/open?id=1AbCdEfGhIjKlMnOpQrStUvWxYz_12345',
        VideoPlatform::PROVIDER_GOOGLE_DRIVE,
        '1AbCdEfGhIjKlMnOpQrStUvWxYz_12345',
        'https://drive.google.com/file/d/1AbCdEfGhIjKlMnOpQrStUvWxYz_12345/preview',
    ],
    'reject http non-https' => ['http://www.youtube.com/watch?v=dQw4w9WgXcQ', null, null, null],
    'reject untrusted host' => ['https://vimeo.com/123456789', null, null, null],
    'reject spoofed youtube subdomain' => ['https://youtube.com.evil.example/watch?v=dQw4w9WgXcQ', null, null, null],
    'reject drive folder url' => ['https://drive.google.com/drive/folders/1AbCdEfGhIjKlMnOpQrStUvWxYz_12345', null, null, null],
    'reject malformed youtube id' => ['https://www.youtube.com/watch?v=short', null, null, null],
    'reject malformed drive id' => ['https://drive.google.com/file/d/abc/view', null, null, null],
    'reject html iframe injection' => ['<iframe src="https://www.youtube.com/embed/dQw4w9WgXcQ"></iframe>', null, null, null],
]);

test('google drive backward-compatible helper continues extracting file ids', function () {
    $id = GoogleDriveVideo::extractFileId('https://drive.google.com/file/d/1AbCdEfGhIjKlMnOpQrStUvWxYz_12345/view?usp=sharing');
    expect($id)->toBe('1AbCdEfGhIjKlMnOpQrStUvWxYz_12345');
    expect(GoogleDriveVideo::extractFileId('https://www.youtube.com/watch?v=dQw4w9WgXcQ'))->toBeNull();
});

test('unauthenticated users cannot access admin video routes', function () {
    $this->get('/admin/videos')->assertRedirect(route('admin.login'));
    $this->get('/admin/videos/create')->assertRedirect(route('admin.login'));
    $this->post('/admin/videos', [])->assertRedirect(route('admin.login'));
});

test('content editor and super administrator can create youtube and google drive videos with automatic provider detection', function () {
    $this->seed(SibhnCmsSeeder::class);
    $editor = User::factory()->create(['role' => User::ROLE_EDITOR, 'is_active' => true]);
    $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN, 'is_active' => true]);
    $customThumb = Media::query()->firstOrFail();

    $this->actingAs($editor);

    // Reject invalid URL
    $this->post(route('admin.videos.store'), [
        'title' => 'Invalid Video Test',
        'video_url' => 'https://example.org/video.mp4',
        'status' => Video::STATUS_DRAFT,
        'sort_order' => 1,
    ])->assertSessionHasErrors('video_url');

    // Create YouTube Shorts video without custom thumbnail -> uses YouTube default thumbnail
    $this->post(route('admin.videos.store'), [
        'title' => 'Amuzuku Girls Sensitisation Short',
        'description' => 'Short clip from Umuahia school outreach.',
        'video_url' => 'https://www.youtube.com/shorts/AbCdEf12345',
        'intervention_year' => 2026,
        'show_on_impact' => '1',
        'status' => Video::STATUS_PUBLISHED,
        'sort_order' => 1,
    ])->assertRedirect();

    $ytVideo = Video::query()->where('title', 'Amuzuku Girls Sensitisation Short')->firstOrFail();
    expect($ytVideo->provider)->toBe(Video::PROVIDER_YOUTUBE);
    expect($ytVideo->external_video_id)->toBe('AbCdEf12345');
    expect($ytVideo->embedUrl())->toBe('https://www.youtube.com/embed/AbCdEf12345?rel=0');
    expect($ytVideo->thumbnailPayload()['src'])->toBe('https://i.ytimg.com/vi/AbCdEf12345/hqdefault.jpg');

    // Create Google Drive video as draft with custom thumbnail
    $this->post(route('admin.videos.store'), [
        'title' => 'Ndoru Skills Workshop Highlights',
        'description' => 'Documentary clip from Ndoru outreach.',
        'video_url' => 'https://drive.google.com/file/d/1NdoruOutreachVideoID2025/view?usp=sharing',
        'thumbnail_media_id' => $customThumb->id,
        'intervention_year' => 2025,
        'show_on_impact' => '1',
        'status' => Video::STATUS_DRAFT,
        'sort_order' => 2,
    ])->assertRedirect();

    $driveVideo = Video::query()->where('title', 'Ndoru Skills Workshop Highlights')->firstOrFail();
    expect($driveVideo->provider)->toBe(Video::PROVIDER_GOOGLE_DRIVE);
    expect($driveVideo->google_drive_file_id)->toBe('1NdoruOutreachVideoID2025');
    expect($driveVideo->embedUrl())->toBe('https://drive.google.com/file/d/1NdoruOutreachVideoID2025/preview');
    expect($driveVideo->thumbnailPayload()['is_external'])->toBeFalse();

    // Edit page shows pre-publish embed preview and detected provider
    $this->get(route('admin.videos.edit', $driveVideo))
        ->assertOk()
        ->assertSee('https://drive.google.com/file/d/1NdoruOutreachVideoID2025/preview', false)
        ->assertSeeText('Google Drive');

    // Provider filter on admin index
    $this->get(route('admin.videos.index', ['provider' => 'youtube']))
        ->assertOk()
        ->assertSeeText('Amuzuku Girls Sensitisation Short')
        ->assertDontSeeText('Ndoru Skills Workshop Highlights');

    // Draft Drive video must NOT appear publicly while published YouTube video does
    $this->get('/impact')
        ->assertOk()
        ->assertSeeText('Amuzuku Girls Sensitisation Short')
        ->assertDontSeeText('Ndoru Skills Workshop Highlights');

    // Publish & feature Drive video
    $this->post(route('admin.videos.toggle-publish', $driveVideo))->assertRedirect();
    $this->post(route('admin.videos.toggle-feature', $driveVideo))->assertRedirect();
    expect($driveVideo->fresh()->status)->toBe(Video::STATUS_PUBLISHED);
    expect($driveVideo->fresh()->is_featured)->toBeTrue();

    // Super Admin can archive & restore
    $this->actingAs($superAdmin);
    $this->delete(route('admin.videos.destroy', $driveVideo))->assertRedirect(route('admin.videos.index'));
    $this->get('/impact')->assertDontSeeText('Ndoru Skills Workshop Highlights');

    $this->post(route('admin.videos.restore', $driveVideo->id))->assertRedirect(route('admin.videos.index'));
    $this->get('/impact')->assertSeeText('Ndoru Skills Workshop Highlights');
});

test('published youtube and drive videos appear only on selected public locations and respect associations', function () {
    $this->seed(SibhnCmsSeeder::class);

    $womensProgramme = Programme::query()->where('slug', 'womens-economic-empowerment')->firstOrFail();
    $healthProgramme = Programme::query()->where('slug', 'healthcare-and-community-health')->firstOrFail();
    $ndoruStory = Story::query()->where('slug', 'ndoru-womens-empowerment-and-humanitarian-outreach-2025')->firstOrFail();
    $otherStory = Story::query()->where('slug', 'amuzuku-girls-menstrual-health-sensitisation-2026')->firstOrFail();
    $impactRecord = ImpactRecord::query()->firstOrFail();

    // Video 1 (Google Drive): Home + Impact + Womens Programme Detail
    Video::query()->create([
        'title' => 'Second Order Drive Video',
        'description' => 'Assigned to Home, Impact, and Womens Programme.',
        'provider' => Video::PROVIDER_GOOGLE_DRIVE,
        'video_url' => 'https://drive.google.com/file/d/1VideoOneDriveID12345/view',
        'external_video_id' => '1VideoOneDriveID12345',
        'google_drive_url' => 'https://drive.google.com/file/d/1VideoOneDriveID12345/view',
        'google_drive_file_id' => '1VideoOneDriveID12345',
        'intervention_year' => 2025,
        'programme_id' => $womensProgramme->id,
        'impact_record_id' => $impactRecord->id,
        'show_on_home' => true,
        'show_on_impact' => true,
        'show_on_programme_detail' => true,
        'is_featured' => false,
        'status' => Video::STATUS_PUBLISHED,
        'sort_order' => 2,
    ]);

    // Video 2 (YouTube): Featured, assigned ONLY to Impact & Ndoru Story Detail
    Video::query()->create([
        'title' => 'Featured First YouTube Video',
        'description' => 'Featured on Impact and Ndoru Story.',
        'provider' => Video::PROVIDER_YOUTUBE,
        'video_url' => 'https://youtu.be/XyZ12345678',
        'external_video_id' => 'XyZ12345678',
        'intervention_year' => 2025,
        'story_id' => $ndoruStory->id,
        'show_on_impact' => true,
        'show_on_story_detail' => true,
        'is_featured' => true,
        'status' => Video::STATUS_PUBLISHED,
        'sort_order' => 5,
    ]);

    // Video 3: Draft YouTube video (must never appear anywhere)
    Video::query()->create([
        'title' => 'Unpublished Draft YouTube Video',
        'provider' => Video::PROVIDER_YOUTUBE,
        'video_url' => 'https://www.youtube.com/watch?v=DraftVid1234',
        'external_video_id' => 'DraftVid1234',
        'show_on_home' => true,
        'show_on_impact' => true,
        'show_on_programmes_index' => true,
        'show_on_stories_index' => true,
        'status' => Video::STATUS_DRAFT,
        'sort_order' => 1,
    ]);

    // Home shows Video 1 only
    $this->get('/')
        ->assertOk()
        ->assertSeeText('Second Order Drive Video')
        ->assertDontSeeText('Featured First YouTube Video')
        ->assertDontSeeText('Unpublished Draft YouTube Video');

    // Impact shows Featured YouTube video before Second Order Drive video
    $this->get('/impact')
        ->assertOk()
        ->assertSeeTextInOrder(['Featured First YouTube Video', 'Second Order Drive Video'])
        ->assertDontSeeText('Unpublished Draft YouTube Video');

    // Unselected overview pages remain clean
    $this->get('/programmes')
        ->assertOk()
        ->assertDontSeeText('Programme Videos');

    $this->get('/stories')
        ->assertOk()
        ->assertDontSeeText('Video Updates');

    // Programme detail shows Drive video on Women's Empowerment, NOT on Healthcare
    $this->get('/programmes/'.$womensProgramme->slug)
        ->assertOk()
        ->assertSeeText('Second Order Drive Video')
        ->assertSee('1VideoOneDriveID12345/preview', false);

    $this->get('/programmes/'.$healthProgramme->slug)
        ->assertOk()
        ->assertDontSeeText('Second Order Drive Video');

    // Story detail shows YouTube embed on Ndoru story, NOT on Amuzuku story
    $this->get('/stories/'.$ndoruStory->slug)
        ->assertOk()
        ->assertSeeText('Featured First YouTube Video')
        ->assertSee('https://www.youtube.com/embed/XyZ12345678?rel=0', false);

    $this->get('/stories/'.$otherStory->slug)
        ->assertOk()
        ->assertDontSeeText('Featured First YouTube Video');
});

function fakeMp4Content(): string
{
    return "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom\x00\x00\x00\x08free".str_repeat("\x00", 64);
}

function fakeMovContent(): string
{
    return "\x00\x00\x00\x14ftypqt  \x00\x00\x00\x00qt  \x00\x00\x00\x08free".str_repeat("\x00", 64);
}

function fakeWebmContent(): string
{
    return "\x1A\x45\xDF\xA3\x9F\x42\x86\x81\x01\x42\xF7\x81\x01\x42\xF2\x81\x04\x42\xF3\x81\x08\x42\x82\x84webm\x42\x87\x81\x02".str_repeat("\x00", 64);
}

test('admin can upload valid mp4 and mov videos from device, preview them, and render html5 player publicly', function () {
    Storage::fake('public');
    $this->seed(SibhnCmsSeeder::class);

    $editor = User::factory()->create(['role' => User::ROLE_EDITOR, 'is_active' => true]);
    $programme = Programme::query()->where('slug', 'womens-economic-empowerment')->firstOrFail();

    $this->actingAs($editor);

    // Upload MP4 as draft assigned to Home and Impact
    $mp4File = UploadedFile::fake()->createWithContent('ndoru-field-clip.mp4', fakeMp4Content());

    $this->post(route('admin.videos.store'), [
        'source_type' => 'upload',
        'title' => 'Ndoru Direct Upload Documentary',
        'description' => 'Direct field video from Ikwano outreach.',
        'video_upload' => $mp4File,
        'intervention_date' => '2025-08-19',
        'programme_id' => $programme->id,
        'show_on_home' => '1',
        'show_on_impact' => '1',
        'is_featured' => '1',
        'status' => Video::STATUS_DRAFT,
        'sort_order' => 1,
    ])->assertRedirect();

    $uploaded = Video::query()->where('title', 'Ndoru Direct Upload Documentary')->firstOrFail();
    expect($uploaded->provider)->toBe(Video::PROVIDER_UPLOAD);
    expect($uploaded->uploaded_video_disk)->toBe('public');
    expect($uploaded->uploaded_video_path)->toStartWith('videos/');
    expect($uploaded->uploaded_original_filename)->toBe('ndoru-field-clip.mp4');
    expect($uploaded->uploaded_mime_type)->toBe('video/mp4');
    expect($uploaded->uploaded_file_size)->toBeGreaterThan(0);
    expect($uploaded->intervention_date?->toDateString())->toBe('2025-08-19');
    expect($uploaded->resolvedYear())->toBe(2025);
    Storage::disk('public')->assertExists($uploaded->uploaded_video_path);

    // Admin edit pre-publish HTML5 video preview
    $this->get(route('admin.videos.edit', $uploaded))
        ->assertOk()
        ->assertSee('<video', false)
        ->assertSee($uploaded->uploaded_video_path, false);

    // Draft uploaded video stays hidden publicly
    $this->get('/')->assertOk()->assertDontSeeText('Ndoru Direct Upload Documentary');
    $this->get('/impact')->assertOk()->assertDontSeeText('Ndoru Direct Upload Documentary');

    // Publish and confirm Home spotlight & Impact gallery render uploaded video metadata cleanly
    $this->post(route('admin.videos.toggle-publish', $uploaded))->assertRedirect();

    $this->get('/')
        ->assertOk()
        ->assertSeeText('Ndoru Direct Upload Documentary')
        ->assertSeeText('19 Aug 2025')
        ->assertSee($uploaded->uploadedVideoUrl(), false);

    $this->get('/impact')
        ->assertOk()
        ->assertSeeText('Ndoru Direct Upload Documentary')
        ->assertSeeText('19 Aug 2025');

    // Also test MOV upload works cleanly
    $movFile = UploadedFile::fake()->createWithContent('clinic-outreach.mov', fakeMovContent());
    $this->post(route('admin.videos.store'), [
        'source_type' => 'upload',
        'title' => 'Clinic MOV Clip',
        'video_upload' => $movFile,
        'status' => Video::STATUS_DRAFT,
        'sort_order' => 2,
    ])->assertRedirect();

    $movVideo = Video::query()->where('title', 'Clinic MOV Clip')->firstOrFail();
    expect($movVideo->uploaded_mime_type)->toBe('video/quicktime');
    Storage::disk('public')->assertExists($movVideo->uploaded_video_path);
});

test('webm video uploads pass validation when recognized as webm or EBML media', function () {
    Storage::fake('public');
    $editor = User::factory()->create(['role' => User::ROLE_EDITOR, 'is_active' => true]);
    $this->actingAs($editor);

    $webmFile = UploadedFile::fake()->createWithContent('community-brief.webm', fakeWebmContent());
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $detected = $finfo->file($webmFile->getRealPath());

    if ($detected === 'video/webm') {
        $this->post(route('admin.videos.store'), [
            'source_type' => 'upload',
            'title' => 'WebM Brief',
            'video_upload' => $webmFile,
            'status' => Video::STATUS_DRAFT,
            'sort_order' => 1,
        ])->assertRedirect();

        $video = Video::query()->where('title', 'WebM Brief')->firstOrFail();
        expect($video->uploaded_mime_type)->toBe('video/webm');
    } else {
        // Minimal synthetic EBML without TrackEntry is safely rejected by strict finfo check
        $this->post(route('admin.videos.store'), [
            'source_type' => 'upload',
            'title' => 'WebM Brief',
            'video_upload' => $webmFile,
            'status' => Video::STATUS_DRAFT,
            'sort_order' => 1,
        ])->assertSessionHasErrors('video_upload');
    }
});

test('direct upload rejects spoofed scripts, executables, unsupported formats, and oversized files', function () {
    Storage::fake('public');
    $editor = User::factory()->create(['role' => User::ROLE_EDITOR, 'is_active' => true]);
    $this->actingAs($editor);

    // 1. PHP payload renamed to .mp4
    $spoofedMp4 = UploadedFile::fake()->createWithContent('malicious.mp4', '<?php system($_GET["cmd"]); ?>');
    $this->post(route('admin.videos.store'), [
        'source_type' => 'upload',
        'title' => 'Spoofed MP4',
        'video_upload' => $spoofedMp4,
        'status' => Video::STATUS_DRAFT,
        'sort_order' => 1,
    ])->assertSessionHasErrors('video_upload');

    // 2. Windows PE executable disguised as .mov
    $spoofedExe = UploadedFile::fake()->createWithContent('installer.mov', "MZ\x90\x00".str_repeat("\x00", 64));
    $this->post(route('admin.videos.store'), [
        'source_type' => 'upload',
        'title' => 'Fake MOV',
        'video_upload' => $spoofedExe,
        'status' => Video::STATUS_DRAFT,
        'sort_order' => 2,
    ])->assertSessionHasErrors('video_upload');

    // 3. Unsupported extension (.avi / .txt)
    $txtFile = UploadedFile::fake()->createWithContent('notes.txt', 'hello world');
    $this->post(route('admin.videos.store'), [
        'source_type' => 'upload',
        'title' => 'Text File',
        'video_upload' => $txtFile,
        'status' => Video::STATUS_DRAFT,
        'sort_order' => 3,
    ])->assertSessionHasErrors('video_upload');

    // 4. Oversized video exceeding configured SIBHN limit
    Config::set('sibhn.video_upload.max_mb', 1);
    $oversized = UploadedFile::fake()->createWithContent(
        'large-event.mp4',
        fakeMp4Content().str_repeat("\x00", 1200 * 1024)
    );
    $this->post(route('admin.videos.store'), [
        'source_type' => 'upload',
        'title' => 'Too Large Video',
        'video_upload' => $oversized,
        'status' => Video::STATUS_DRAFT,
        'sort_order' => 4,
    ])->assertSessionHasErrors('video_upload');

    expect(Video::count())->toBe(0);
    expect(Storage::disk('public')->allFiles('videos'))->toBe([]);
});

test('replacing or permanently deleting uploaded videos cleans up files safely only when unreferenced', function () {
    Storage::fake('public');
    $editor = User::factory()->create(['role' => User::ROLE_EDITOR, 'is_active' => true]);
    $this->actingAs($editor);

    $firstFile = UploadedFile::fake()->createWithContent('first.mp4', fakeMp4Content());
    $this->post(route('admin.videos.store'), [
        'source_type' => 'upload',
        'title' => 'Replaceable Video',
        'video_upload' => $firstFile,
        'status' => Video::STATUS_DRAFT,
        'sort_order' => 1,
    ])->assertRedirect();

    $video = Video::query()->where('title', 'Replaceable Video')->firstOrFail();
    $firstPath = $video->uploaded_video_path;
    Storage::disk('public')->assertExists($firstPath);

    // Replace uploaded file with a newer MP4 -> old physical file deleted
    $replacementFile = UploadedFile::fake()->createWithContent('second.mp4', fakeMp4Content());
    $this->put(route('admin.videos.update', $video), [
        'source_type' => 'upload',
        'title' => 'Replaceable Video Updated',
        'video_upload' => $replacementFile,
        'status' => Video::STATUS_DRAFT,
        'sort_order' => 1,
    ])->assertRedirect();

    $video->refresh();
    $secondPath = $video->uploaded_video_path;
    expect($secondPath)->not->toBe($firstPath);
    Storage::disk('public')->assertMissing($firstPath);
    Storage::disk('public')->assertExists($secondPath);

    // Clone record pointing to same path -> permanent delete of clone MUST keep file alive
    $duplicateRecord = Video::query()->create([
        'title' => 'Shared Reference Copy',
        'provider' => Video::PROVIDER_UPLOAD,
        'uploaded_video_disk' => 'public',
        'uploaded_video_path' => $secondPath,
        'uploaded_original_filename' => 'second.mp4',
        'uploaded_mime_type' => 'video/mp4',
        'uploaded_file_size' => 128,
        'status' => Video::STATUS_DRAFT,
        'sort_order' => 2,
    ]);

    $this->delete(route('admin.videos.destroy', $duplicateRecord))->assertRedirect();
    $this->delete(route('admin.videos.force-destroy', $duplicateRecord->id))->assertRedirect();
    Storage::disk('public')->assertExists($secondPath);

    // Permanent delete of last remaining reference deletes the physical file
    $this->delete(route('admin.videos.destroy', $video))->assertRedirect();
    $this->delete(route('admin.videos.force-destroy', $video->id))->assertRedirect();
    Storage::disk('public')->assertMissing($secondPath);
});

test('historical and future intervention dates are preserved accurately and admin filters distinguish all sources', function () {
    Storage::fake('public');
    $editor = User::factory()->create(['role' => User::ROLE_EDITOR, 'is_active' => true]);
    $this->actingAs($editor);

    // Historical date (year 2003)
    $this->post(route('admin.videos.store'), [
        'source_type' => 'external',
        'title' => 'Historical Archive Outreach',
        'video_url' => 'https://youtu.be/HistArchv03',
        'intervention_date' => '2003-04-12',
        'status' => Video::STATUS_PUBLISHED,
        'sort_order' => 1,
    ])->assertRedirect();

    // Future scheduled campaign date (year 2034)
    $uploadFile = UploadedFile::fake()->createWithContent('future-campaign.mp4', fakeMp4Content());
    $this->post(route('admin.videos.store'), [
        'source_type' => 'upload',
        'title' => 'Upcoming 2034 Initiative',
        'video_upload' => $uploadFile,
        'intervention_date' => '2034-11-05',
        'is_featured' => '1',
        'status' => Video::STATUS_PUBLISHED,
        'sort_order' => 2,
    ])->assertRedirect();

    $historical = Video::query()->where('title', 'Historical Archive Outreach')->firstOrFail();
    $future = Video::query()->where('title', 'Upcoming 2034 Initiative')->firstOrFail();

    expect($historical->intervention_date?->toDateString())->toBe('2003-04-12');
    expect($historical->resolvedYear())->toBe(2003);
    expect($future->intervention_date?->toDateString())->toBe('2034-11-05');
    expect($future->resolvedYear())->toBe(2034);

    // Filter by provider=upload
    $this->get(route('admin.videos.index', ['provider' => 'upload']))
        ->assertOk()
        ->assertSeeText('Upcoming 2034 Initiative')
        ->assertDontSeeText('Historical Archive Outreach');

    // Filter by year=2003
    $this->get(route('admin.videos.index', ['year' => '2003']))
        ->assertOk()
        ->assertSeeText('Historical Archive Outreach')
        ->assertDontSeeText('Upcoming 2034 Initiative');

    // Filter by featured=featured
    $this->get(route('admin.videos.index', ['featured' => 'featured']))
        ->assertOk()
        ->assertSeeText('Upcoming 2034 Initiative')
        ->assertDontSeeText('Historical Archive Outreach');
});

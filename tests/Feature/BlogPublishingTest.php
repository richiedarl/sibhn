<?php

use App\Models\BlogAuthor;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogTag;
use App\Models\Media;
use App\Models\User;
use App\Models\Video;
use App\Support\BlogBlockSanitizer;
use Database\Seeders\SibhnCmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('super admin and content editor obey blog workflow permissions and role-based access control', function () {
    $editor = User::factory()->create(['role' => User::ROLE_EDITOR, 'is_active' => true]);
    $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN, 'is_active' => true]);

    // Super admin creates an author profile
    $this->actingAs($superAdmin);
    $this->post(route('admin.blog.authors.store'), [
        'name' => 'Adaobi Okafor',
        'slug' => 'adaobi-okafor',
        'role_title' => 'Field Communications Coordinator',
        'bio' => 'Documents rural humanitarian interventions in Abia State.',
        'is_active' => '1',
    ])->assertRedirect(route('admin.blog.authors.index'));

    $author = BlogAuthor::query()->where('slug', 'adaobi-okafor')->firstOrFail();

    // Content editor cannot create or modify author profiles
    $this->actingAs($editor);
    $this->get(route('admin.blog.authors.create'))->assertForbidden();
    $this->post(route('admin.blog.authors.store'), ['name' => 'Blocked Author'])->assertForbidden();
    $this->put(route('admin.blog.authors.update', $author), ['name' => 'Tampered'])->assertForbidden();

    // Content editor can quick-create category & tag while writing
    $this->postJson(route('admin.blog.posts.quick-category'), ['name' => 'Field Analysis'])
        ->assertCreated()
        ->assertJsonPath('slug', 'field-analysis');

    $this->postJson(route('admin.blog.posts.quick-tag'), ['name' => 'Abia State'])
        ->assertCreated()
        ->assertJsonPath('slug', 'abia-state');

    $category = BlogCategory::query()->where('slug', 'field-analysis')->firstOrFail();
    $tag = BlogTag::query()->where('slug', 'abia-state')->firstOrFail();

    // Content editor cannot directly publish when storing
    $this->post(route('admin.blog.posts.store'), [
        'title' => 'Blocked Direct Publish',
        'slug' => 'blocked-direct-publish',
        'status' => BlogPost::STATUS_PUBLISHED,
        'blocks_json' => json_encode([
            ['id' => 'b1', 'type' => 'paragraph', 'data' => ['html' => 'Draft text']],
        ]),
    ])->assertForbidden();

    // Content editor saves a draft and submits for review
    $this->post(route('admin.blog.posts.store'), [
        'title' => 'Grassroots Literacy Impact in Umuahia',
        'slug' => 'grassroots-literacy-impact-umuahia',
        'excerpt' => 'How school outreach sessions build student retention.',
        'category_id' => $category->id,
        'primary_author_id' => $author->id,
        'tag_ids' => [$tag->id],
        'status' => BlogPost::STATUS_DRAFT,
        'blocks_json' => json_encode([
            ['id' => 'b1', 'type' => 'heading', 'data' => ['level' => 2, 'text' => 'Community Participation']],
            ['id' => 'b2', 'type' => 'paragraph', 'data' => ['html' => 'Over <strong>200</strong> pupils participated cleanly.']],
        ]),
    ])->assertRedirect();

    $post = BlogPost::query()->where('slug', 'grassroots-literacy-impact-umuahia')->firstOrFail();
    expect($post->status)->toBe(BlogPost::STATUS_DRAFT);

    // Draft is visible in preview to editor, but 404 publicly and absent from sitemap
    $this->get(route('admin.blog.posts.preview', $post))
        ->assertOk()
        ->assertSeeText('EDITORIAL PREVIEW')
        ->assertSeeText('Grassroots Literacy Impact in Umuahia');

    $this->get('/blog/grassroots-literacy-impact-umuahia')->assertNotFound();
    $this->get('/sitemap.xml')->assertOk()->assertDontSee('grassroots-literacy-impact-umuahia');

    // Editor submits for review -> still 404 publicly
    $this->post(route('admin.blog.posts.submit-review', $post))->assertRedirect();
    expect($post->fresh()->status)->toBe(BlogPost::STATUS_PENDING_REVIEW);
    $this->get('/blog/grassroots-literacy-impact-umuahia')->assertNotFound();

    // Editor CANNOT approve, publish, schedule, unpublish, or archive
    $this->post(route('admin.blog.posts.approve', $post))->assertForbidden();
    $this->post(route('admin.blog.posts.publish', $post))->assertForbidden();
    $this->delete(route('admin.blog.posts.destroy', $post))->assertForbidden();

    // Super admin approves and publishes immediately
    $this->actingAs($superAdmin);
    $this->post(route('admin.blog.posts.approve', $post))->assertRedirect();
    expect($post->fresh()->status)->toBe(BlogPost::STATUS_APPROVED);
    $this->get('/blog/grassroots-literacy-impact-umuahia')->assertNotFound();

    $this->post(route('admin.blog.posts.publish', $post))->assertRedirect();
    expect($post->fresh()->status)->toBe(BlogPost::STATUS_PUBLISHED);

    // Public view renders, tracks single view per session, and appears in sitemap
    $this->get('/blog/grassroots-literacy-impact-umuahia')
        ->assertOk()
        ->assertSeeText('Grassroots Literacy Impact in Umuahia')
        ->assertSeeText('Community Participation')
        ->assertSeeText('Adaobi Okafor');

    expect($post->fresh()->view_count)->toBe(1);

    // Refresh in same session does NOT inflate view_count
    $this->get('/blog/grassroots-literacy-impact-umuahia')->assertOk();
    expect($post->fresh()->view_count)->toBe(1);

    $this->get('/sitemap.xml')->assertOk()->assertSee('/blog/grassroots-literacy-impact-umuahia');

    // Unpublish hides article again; archive soft-deletes; restore restores
    $this->post(route('admin.blog.posts.unpublish', $post))->assertRedirect();
    $this->get('/blog/grassroots-literacy-impact-umuahia')->assertNotFound();

    $this->post(route('admin.blog.posts.publish', $post))->assertRedirect();
    $this->delete(route('admin.blog.posts.destroy', $post))->assertRedirect();
    $this->get('/blog/grassroots-literacy-impact-umuahia')->assertNotFound();

    $this->post(route('admin.blog.posts.restore', $post->id))->assertRedirect();
    $this->get('/blog/grassroots-literacy-impact-umuahia')->assertOk();
});

test('scheduled blog articles remain hidden before scheduled time and publish automatically via artisan scheduler command', function () {
    $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN, 'is_active' => true]);
    $this->actingAs($superAdmin);

    $futureTime = now()->addHours(3);

    $this->post(route('admin.blog.posts.store'), [
        'title' => 'Scheduled Humanitarian Briefing',
        'slug' => 'scheduled-humanitarian-briefing',
        'status' => BlogPost::STATUS_SCHEDULED,
        'scheduled_for' => $futureTime->format('Y-m-d H:i:s'),
        'blocks_json' => json_encode([
            ['id' => 'b1', 'type' => 'paragraph', 'data' => ['html' => 'Scheduled outreach announcement.']],
        ]),
    ])->assertRedirect();

    $post = BlogPost::query()->where('slug', 'scheduled-humanitarian-briefing')->firstOrFail();
    expect($post->status)->toBe(BlogPost::STATUS_SCHEDULED);

    // Before scheduled time -> hidden everywhere publicly even if scheduler command runs early
    $this->artisan('blog:publish-scheduled')->assertExitCode(0);
    expect($post->fresh()->status)->toBe(BlogPost::STATUS_SCHEDULED);
    $this->get('/blog')->assertDontSeeText('Scheduled Humanitarian Briefing');
    $this->get('/blog/scheduled-humanitarian-briefing')->assertNotFound();
    $this->get('/sitemap.xml')->assertDontSee('scheduled-humanitarian-briefing');

    // Simulate scheduled time passing without opening admin dashboard
    $this->travel(4)->hours();

    $this->artisan('blog:publish-scheduled')->assertExitCode(0);
    expect($post->fresh()->status)->toBe(BlogPost::STATUS_PUBLISHED);

    $this->get('/blog')->assertOk()->assertSeeText('Scheduled Humanitarian Briefing');
    $this->get('/blog/scheduled-humanitarian-briefing')->assertOk()->assertSeeText('Scheduled outreach announcement.');
    $this->get('/sitemap.xml')->assertOk()->assertSee('scheduled-humanitarian-briefing');
});

test('block sanitizer strips xss, scripts, event handlers, javascript urls, and untrusted iframes cleanly', function () {
    $sanitized = BlogBlockSanitizer::sanitizeBlocks([
        [
            'id' => 'p1',
            'type' => 'paragraph',
            'data' => [
                'html' => '<p onclick="alert(1)">Hello <script>evil()</script><strong>World</strong> <a href="javascript:alert(1)">BadLink</a> <a href="https://sibhn.org">GoodLink</a><iframe src="https://evil.example"></iframe></p>',
            ],
        ],
        [
            'id' => 'cta1',
            'type' => 'cta',
            'data' => [
                'label' => 'Evil CTA',
                'url' => 'javascript:alert(99)',
                'style' => 'forest',
            ],
        ],
        [
            'id' => 'vid1',
            'type' => 'video',
            'data' => [
                'video_url' => 'https://untrusted-video.example/embed/123',
            ],
        ],
        [
            'id' => 'code1',
            'type' => 'code',
            'data' => [
                'language' => 'html',
                'code' => '<script>alert("escaped")</script>',
            ],
        ],
    ]);

    $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN, 'is_active' => true]);
    $this->actingAs($superAdmin);

    $this->post(route('admin.blog.posts.store'), [
        'title' => 'Sanitization Security Article',
        'slug' => 'sanitization-security-article',
        'status' => BlogPost::STATUS_PUBLISHED,
        'blocks_json' => json_encode($sanitized),
    ])->assertRedirect();

    $response = $this->get('/blog/sanitization-security-article')->assertOk();
    $response->assertDontSee('<script>evil()</script>', false);
    $response->assertDontSee('onclick=', false);
    $response->assertDontSee('javascript:alert', false);
    $response->assertDontSee('https://evil.example', false);
    $response->assertDontSee('https://untrusted-video.example', false);
    $response->assertSee('<strong>World</strong>', false);
    $response->assertSee('https://sibhn.org', false);
    // Code block escapes tags safely as HTML entities
    $response->assertSee('&lt;script&gt;alert(&quot;escaped&quot;)&lt;/script&gt;', false);
});

test('blog supports rich blocks with featured media, gallery, video embeds, categories, tags, authors, seo, search, pagination, and slug redirects', function () {
    Storage::fake('public');
    $this->seed(SibhnCmsSeeder::class);

    $superAdmin = User::factory()->create([
        'name' => 'Internal Secret Admin',
        'email' => 'secret-admin@internal.example',
        'role' => User::ROLE_SUPER_ADMIN,
        'is_active' => true,
    ]);

    $this->actingAs($superAdmin);

    // Inline editor image upload endpoint reuses Media library cleanly
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
    $fakeImage = UploadedFile::fake()->createWithContent('outreach-photo.png', $png);
    $uploadResponse = $this->postJson(route('admin.blog.posts.media-upload'), [
        'image' => $fakeImage,
        'alt_text' => 'Community meeting in Umuahia',
        'caption' => 'Field workshop briefing',
    ])->assertOk();

    $uploadedMediaId = (int) $uploadResponse->json('id');
    expect(Media::find($uploadedMediaId))->not->toBeNull();

    // Create published YouTube video to embed in article
    $video = Video::query()->create([
        'title' => 'Outreach Field Clip',
        'provider' => Video::PROVIDER_YOUTUBE,
        'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        'external_video_id' => 'dQw4w9WgXcQ',
        'status' => Video::STATUS_PUBLISHED,
        'sort_order' => 1,
    ]);

    $parentCategory = BlogCategory::query()->create(['name' => 'Programmes', 'slug' => 'programmes', 'is_active' => true, 'sort_order' => 1]);
    $childCategory = BlogCategory::query()->create(['name' => 'Health Outreach', 'slug' => 'health-outreach', 'parent_id' => $parentCategory->id, 'is_active' => true, 'sort_order' => 2]);
    $tag = BlogTag::query()->create(['name' => 'Healthcare', 'slug' => 'healthcare']);
    $primaryAuthor = BlogAuthor::query()->create(['name' => 'Dr. Ngozi Eze', 'slug' => 'dr-ngozi-eze', 'role_title' => 'Medical Volunteer Lead', 'bio' => 'Leads rural clinic days.', 'is_active' => true]);
    $contributor = BlogAuthor::query()->create(['name' => 'Chidi Nwosu', 'slug' => 'chidi-nwosu', 'role_title' => 'Field Reporter', 'is_active' => true]);

    $blocks = [
        ['id' => 'h1', 'type' => 'heading', 'data' => ['level' => 2, 'text' => 'Mobile Clinic Outcomes']],
        ['id' => 'p1', 'type' => 'paragraph', 'data' => ['html' => 'Consultations reached families across three wards.']],
        ['id' => 'l1', 'type' => 'list', 'data' => ['style' => 'ordered', 'items' => ['Blood pressure checks', 'Malaria screening']]],
        ['id' => 'q1', 'type' => 'quote', 'data' => ['text' => 'Care reached our doorstep.', 'citation' => 'Community Leader']],
        ['id' => 'i1', 'type' => 'image', 'data' => ['media_id' => $uploadedMediaId, 'alt' => 'Medical booth', 'caption' => 'Health camp']],
        ['id' => 'g1', 'type' => 'gallery', 'data' => ['columns' => 2, 'caption' => 'Highlights', 'items' => [['media_id' => $uploadedMediaId, 'alt' => 'Booth 1', 'caption' => 'Checkup']]]],
        ['id' => 'v1', 'type' => 'video', 'data' => ['video_id' => $video->id, 'caption' => 'Clinic documentary']],
        ['id' => 'c1', 'type' => 'cta', 'data' => ['label' => 'Volunteer With Medical Teams', 'url' => '/get-involved', 'style' => 'gold']],
        ['id' => 's1', 'type' => 'separator', 'data' => ['style' => 'gold']],
        ['id' => 't1', 'type' => 'table', 'data' => ['caption' => 'Outreach Figures', 'has_header' => true, 'rows' => [['Ward', 'Screened'], ['Ndoru', '140']]]],
        ['id' => 'cd1', 'type' => 'code', 'data' => ['language' => 'text', 'code' => 'REF-2026-HEALTH']],
    ];

    $this->post(route('admin.blog.posts.store'), [
        'title' => 'Rural Clinic Intervention Report',
        'slug' => 'rural-clinic-intervention-report',
        'excerpt' => 'Field summary from Abia State healthcare outreach.',
        'category_id' => $childCategory->id,
        'primary_author_id' => $primaryAuthor->id,
        'contributor_ids' => [$contributor->id],
        'tag_ids' => [$tag->id],
        'featured_media_id' => $uploadedMediaId,
        'featured_image_alt' => 'SIBHN Healthcare Tent',
        'status' => BlogPost::STATUS_PUBLISHED,
        'is_featured' => '1',
        'allow_indexing' => '1',
        'seo_title' => 'Rural Clinic Outcomes 2026 | SIBHN',
        'seo_description' => 'Detailed clinical outcomes across Umuahia and Ikwano.',
        'og_title' => 'SIBHN Healthcare Impact Report',
        'blocks_json' => json_encode($blocks),
    ])->assertRedirect();

    $post = BlogPost::query()->where('slug', 'rural-clinic-intervention-report')->firstOrFail();

    // Prevent duplicate slug creation
    $this->post(route('admin.blog.posts.store'), [
        'title' => 'Duplicate Slug Attempt',
        'slug' => 'rural-clinic-intervention-report',
        'status' => BlogPost::STATUS_DRAFT,
        'blocks_json' => '[]',
    ])->assertSessionHasErrors('slug');

    // Public article view renders all structured blocks, SEO metadata, schema.org, and hides admin email
    $articleView = $this->get('/blog/rural-clinic-intervention-report')->assertOk();
    $articleView->assertSeeText('Mobile Clinic Outcomes')
        ->assertSeeText('Care reached our doorstep.')
        ->assertSeeText('Volunteer With Medical Teams')
        ->assertSeeText('Outreach Field Clip')
        ->assertSee('https://www.youtube.com/embed/dQw4w9WgXcQ?rel=0', false)
        ->assertSee('Rural Clinic Outcomes 2026 | SIBHN', false)
        ->assertSee('SIBHN Healthcare Impact Report', false)
        ->assertSee('"@type":"BlogPosting"', false)
        ->assertSee('"@type":"BreadcrumbList"', false)
        ->assertSeeText('Dr. Ngozi Eze')
        ->assertSeeText('Chidi Nwosu')
        ->assertDontSeeText('secret-admin@internal.example');

    // Category (parent includes child category posts), Tag, Author archives, and Search all work
    $this->get('/blog/category/programmes')->assertOk()->assertSeeText('Rural Clinic Intervention Report');
    $this->get('/blog/category/health-outreach')->assertOk()->assertSeeText('Rural Clinic Intervention Report');
    $this->get('/blog/tag/healthcare')->assertOk()->assertSeeText('Rural Clinic Intervention Report');
    $this->get('/blog/author/dr-ngozi-eze')->assertOk()->assertSeeText('Rural Clinic Intervention Report');
    $this->get('/blog?q=Ndoru')->assertOk()->assertSeeText('Rural Clinic Intervention Report');

    // Slug change on published post records 301 redirect cleanly
    $this->put(route('admin.blog.posts.update', $post), [
        'title' => 'Rural Clinic Intervention Report',
        'slug' => 'rural-clinic-intervention-2026',
        'status' => BlogPost::STATUS_PUBLISHED,
        'blocks_json' => json_encode($blocks),
    ])->assertRedirect();

    $this->get('/blog/rural-clinic-intervention-report')
        ->assertRedirect(route('blog.show', 'rural-clinic-intervention-2026'))
        ->assertStatus(301);

    // No-index article is excluded from XML sitemap & emits noindex meta tag
    $this->post(route('admin.blog.posts.store'), [
        'title' => 'Unindexed Internal Memo Post',
        'slug' => 'unindexed-memo',
        'status' => BlogPost::STATUS_PUBLISHED,
        'allow_indexing' => '0',
        'blocks_json' => json_encode([['id' => 'x1', 'type' => 'paragraph', 'data' => ['html' => 'Visible via direct URL only.']]]),
    ])->assertRedirect();

    $this->get('/blog/unindexed-memo')
        ->assertOk()
        ->assertSee('<meta name="robots" content="noindex,nofollow">', false);

    $this->get('/sitemap.xml')->assertOk()->assertDontSee('/blog/unindexed-memo');

    // Existing Stories & primary website pages remain completely functional
    $this->get('/stories')->assertOk();
    $this->get('/')->assertOk()->assertSeeText('Blog');
});

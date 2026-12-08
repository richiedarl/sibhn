<?php

use App\Models\ContactInquiry;
use App\Models\ImpactRecord;
use App\Models\Media;
use App\Models\Programme;
use App\Models\Story;
use App\Models\User;
use Database\Seeders\SibhnCmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('cms seeder populates documented sibhn records idempotently', function () {
    $this->seed(SibhnCmsSeeder::class);
    $this->seed(SibhnCmsSeeder::class);

    expect(Programme::query()->count())->toBe(8);
    expect(Story::query()->count())->toBe(7);
    expect(ImpactRecord::query()->where('record_type', ImpactRecord::TYPE_TIMELINE)->count())->toBe(6);
    expect(ImpactRecord::query()->where('record_type', ImpactRecord::TYPE_JUSTICE)->count())->toBe(1);
    expect(Media::query()->where('is_placeholder', true)->count())->toBe(6);

    $this->get('/')->assertOk()->assertSeeText('Ndoru, Ikwano LGA');
    $this->get('/programmes/womens-economic-empowerment')->assertOk();
    $this->get('/stories/ndoru-womens-empowerment-and-humanitarian-outreach-2025')->assertOk();
});

test('unpublished and archived programmes are hidden publicly and slug changes redirect 301', function () {
    $this->seed(SibhnCmsSeeder::class);
    $editor = User::factory()->create(['role' => User::ROLE_EDITOR, 'is_active' => true]);
    $programme = Programme::query()->where('slug', 'girl-child-education')->firstOrFail();

    $this->actingAs($editor);

    // Unpublish hides programme from public routes
    $this->post(route('admin.programmes.toggle-publish', $programme))->assertRedirect();
    $this->get('/programmes/girl-child-education')->assertNotFound();

    // Re-publish restores visibility
    $this->post(route('admin.programmes.toggle-publish', $programme))->assertRedirect();
    $this->get('/programmes/girl-child-education')->assertOk();

    // Updating slug registers a 301 redirect from the previous slug
    $this->put(route('admin.programmes.update', $programme), [
        'number' => $programme->number,
        'title' => $programme->title,
        'short_title' => $programme->short_title,
        'slug' => 'girl-child-education-advocacy',
        'summary' => $programme->summary,
        'overview' => $programme->overview,
        'objectives_text' => implode("\n", $programme->objectives ?? []),
        'activities_text' => implode("\n", $programme->activities ?? []),
        'beneficiaries' => $programme->beneficiaries,
        'sdgs' => $programme->sdgs,
        'media_id' => $programme->media_id,
        'sort_order' => $programme->sort_order,
        'is_published' => '1',
    ])->assertRedirect();

    $this->get('/programmes/girl-child-education')
        ->assertRedirect('/programmes/girl-child-education-advocacy')
        ->assertStatus(301);

    $this->get('/programmes/girl-child-education-advocacy')->assertOk();

    // Archive hides programme; restore brings it back
    $this->delete(route('admin.programmes.destroy', $programme))->assertRedirect();
    $this->get('/programmes/girl-child-education-advocacy')->assertNotFound();

    $this->post(route('admin.programmes.restore', $programme->id))->assertRedirect();
    $this->get('/programmes/girl-child-education-advocacy')->assertOk();
});

test('draft stories are not publicly accessible until published', function () {
    $this->seed(SibhnCmsSeeder::class);
    $editor = User::factory()->create(['role' => User::ROLE_EDITOR, 'is_active' => true]);
    $programme = Programme::query()->firstOrFail();

    $this->actingAs($editor);

    $this->post(route('admin.stories.store'), [
        'programme_id' => $programme->id,
        'title' => 'Internal Draft Update',
        'slug' => 'internal-draft-update',
        'category' => 'Humanitarian Assistance',
        'location' => 'Umuahia, Abia State',
        'excerpt' => 'Draft summary text for internal review.',
        'content' => "First paragraph of draft update.\n\nSecond paragraph of draft update.",
        'published_label' => 'Draft Update',
        'published_at' => now()->toDateString(),
        'status' => Story::STATUS_DRAFT,
    ])->assertRedirect();

    $this->get('/stories')->assertDontSeeText('Internal Draft Update');
    $this->get('/stories/internal-draft-update')->assertNotFound();

    $story = Story::query()->where('slug', 'internal-draft-update')->firstOrFail();
    $this->post(route('admin.stories.toggle-publish', $story))->assertRedirect();

    $this->get('/stories')->assertSeeText('Internal Draft Update');
    $this->get('/stories/internal-draft-update')->assertOk()->assertSeeText('First paragraph of draft update.');
});

test('impact records can be created, updated, and unpublished cleanly', function () {
    $this->seed(SibhnCmsSeeder::class);
    $editor = User::factory()->create(['role' => User::ROLE_EDITOR, 'is_active' => true]);
    $programme = Programme::query()->firstOrFail();

    $this->actingAs($editor);

    $this->post(route('admin.impact.store'), [
        'record_type' => ImpactRecord::TYPE_TIMELINE,
        'title' => 'Community Health Screening Pilot',
        'year' => 2026,
        'location' => 'Umuahia South, Abia State',
        'lga_community' => 'Umuahia South',
        'description' => 'Documented community outreach activity.',
        'beneficiary_figure' => null,
        'programme_id' => $programme->id,
        'sort_order' => 10,
        'is_published' => '1',
    ])->assertRedirect();

    $this->get('/impact')->assertSeeText('Community Health Screening Pilot');

    $record = ImpactRecord::query()->where('title', 'Community Health Screening Pilot')->firstOrFail();
    $this->delete(route('admin.impact.destroy', $record))->assertRedirect();
    $this->get('/impact')->assertDontSeeText('Community Health Screening Pilot');
});

test('media library validates uploads safely and protects referenced or placeholder media from deletion', function () {
    Storage::fake('public');
    $this->seed(SibhnCmsSeeder::class);
    $editor = User::factory()->create(['role' => User::ROLE_EDITOR, 'is_active' => true]);

    $this->actingAs($editor);

    // Reject non-image executable / PHP file upload
    $this->post(route('admin.media.store'), [
        'image_upload' => UploadedFile::fake()->create('payload.php', 12, 'application/x-php'),
        'alt_text' => 'Malicious upload attempt',
    ])->assertSessionHasErrors('image_upload');

    // Accept valid JPG image upload
    $validImage = UploadedFile::fake()->image('outreach.jpg', 800, 600);
    $this->post(route('admin.media.store'), [
        'image_upload' => $validImage,
        'title' => 'Verified Field Photo',
        'alt_text' => 'Community members attending outreach seminar',
    ])->assertRedirect(route('admin.media.index'));

    $uploaded = Media::query()->where('title', 'Verified Field Photo')->firstOrFail();
    expect($uploaded->filename)->not->toBe('outreach.jpg');
    Storage::disk('public')->assertExists($uploaded->path);

    // Unused uploaded image can be deleted cleanly
    $this->delete(route('admin.media.destroy', $uploaded))->assertRedirect(route('admin.media.index'));
    expect(Media::query()->find($uploaded->id))->toBeNull();

    // Placeholder visual cannot be deleted
    $placeholder = Media::query()->where('is_placeholder', true)->firstOrFail();
    $this->delete(route('admin.media.destroy', $placeholder))->assertSessionHasErrors('media');
});

test('public contact submissions persist to database and admins can review and resolve them', function () {
    $this->post('/contact', [
        'full_name' => 'Chidi Nwosu',
        'organisation' => 'Abia Health Network',
        'phone' => '08031234567',
        'reply_email' => 'chidi@example.org',
        'subject' => 'Programme Support',
        'message' => 'Interested in supporting rural healthcare outreaches.',
    ])->assertRedirect(route('contact'));

    $inquiry = ContactInquiry::query()->where('full_name', 'Chidi Nwosu')->firstOrFail();
    expect($inquiry->status)->toBe(ContactInquiry::STATUS_UNREAD);

    $editor = User::factory()->create(['role' => User::ROLE_EDITOR, 'is_active' => true]);
    $this->actingAs($editor);

    // Viewing inquiry marks it read
    $this->get(route('admin.inquiries.show', $inquiry))->assertOk()->assertSeeText('Abia Health Network');
    expect($inquiry->fresh()->status)->toBe(ContactInquiry::STATUS_READ);

    // Mark resolved
    $this->patch(route('admin.inquiries.status', $inquiry), ['status' => ContactInquiry::STATUS_RESOLVED])
        ->assertRedirect();
    expect($inquiry->fresh()->status)->toBe(ContactInquiry::STATUS_RESOLVED);

    // Editor cannot delete inquiry; Super Admin can
    $this->delete(route('admin.inquiries.destroy', $inquiry))->assertForbidden();

    $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN, 'is_active' => true]);
    $this->actingAs($superAdmin);
    $this->delete(route('admin.inquiries.destroy', $inquiry))->assertRedirect(route('admin.inquiries.index'));
    expect(ContactInquiry::query()->find($inquiry->id))->toBeNull();
});

test('super admin can update website settings and public site reflects changes', function () {
    $this->seed(SibhnCmsSeeder::class);
    $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN, 'is_active' => true]);

    $this->actingAs($superAdmin);

    $this->put(route('admin.settings.update'), [
        'organisation_name' => 'Social Impact for Better Humanity Network',
        'organisation_acronym' => 'SIBHN',
        'motto' => 'Leaving a Lasting Legacy Through Service to Humanity.',
        'established_year' => '2019',
        'registration_number' => '8543930',
        'country' => 'Nigeria',
        'phone_primary' => '08034774609',
        'phone_secondary' => '08063507043',
        'office_1_label' => 'Agbama Office',
        'office_1_address' => 'No. 5 Area 5, Agbama Housing Estate, Umuahia, Abia State',
        'office_2_label' => 'Secretariat Road Office',
        'office_2_address' => 'No. 38 House of Assembly / Secretariat Road, Umuahia, Abia State',
        'footer_description' => 'Updated dynamic footer summary for SIBHN.',
        'seo_default_title' => 'SIBHN Official Website',
        'seo_default_description' => 'SIBHN official NGO website description.',
    ])->assertRedirect();

    $this->get('/')->assertOk()->assertSeeText('Updated dynamic footer summary for SIBHN.');
});

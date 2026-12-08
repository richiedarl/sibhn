<?php

use App\Models\Media;
use App\Models\Programme;
use App\Models\Story;
use App\Models\Video;
use App\Services\PublicContentService;
use Database\Seeders\OutreachMediaSeeder;
use Database\Seeders\SibhnCmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('outreach media seeder binds genuine field photos and videos without breaking placeholder baseline', function () {
    $this->seed(SibhnCmsSeeder::class);
    $this->seed(OutreachMediaSeeder::class);

    // SibhnCmsSeeder placeholders stay intact for backward compatibility while genuine outreach assets are added.
    expect(Media::query()->where('is_placeholder', true)->count())->toBe(6);
    expect(Media::query()->where('is_placeholder', false)->count())->toBeGreaterThanOrEqual(20);

    expect(Video::query()->where('status', Video::STATUS_PUBLISHED)->count())->toBe(12);
    expect(Video::query()->where('provider', Video::PROVIDER_UPLOAD)->count())->toBe(1);
    expect(Video::query()->where('provider', Video::PROVIDER_GOOGLE_DRIVE)->count())->toBe(11);

    $defaults = PublicContentService::mediaDefaults();
    expect($defaults['hero']['src'])->toContain('outreach/2024_imenyi/');
    expect($defaults['community_health']['src'])->toContain('outreach/2023_awoja/');
    expect($defaults['girl_child_education']['src'])->toContain('outreach/menstrual_hygiene/');

    $awojaProgramme = Programme::query()->where('slug', 'healthcare-and-community-health')->with('media')->firstOrFail();
    expect($awojaProgramme->media?->is_placeholder)->toBeFalse();

    $imenyiStory = Story::query()->where('slug', 'imenyi-bende-community-support-outreach-2024')->with('media')->firstOrFail();
    expect($imenyiStory->media?->is_placeholder)->toBeFalse();

    $this->get('/')->assertOk()->assertSee('Imenyi Community Support &amp; Dialogue', false);
    $this->get('/impact')->assertOk()->assertSee('awoja-2023-relief-preparation.mp4', false);
});

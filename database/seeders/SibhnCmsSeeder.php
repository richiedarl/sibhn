<?php

namespace Database\Seeders;

use App\Data\SibhnContent;
use App\Models\ImpactRecord;
use App\Models\Media;
use App\Models\Programme;
use App\Models\Setting;
use App\Models\Story;
use Illuminate\Database\Seeder;

class SibhnCmsSeeder extends Seeder
{
    /**
     * Idempotently populate the CMS database with verified SIBHN content from SibhnContent.
     */
    public function run(): void
    {
        $mediaByPath = [];
        foreach (SibhnContent::media() as $key => $item) {
            $path = $item['src'];
            $fullPath = public_path($path);
            $sizeBytes = file_exists($fullPath) ? (int) filesize($fullPath) : 0;

            $media = Media::query()->updateOrCreate(
                ['path' => $path],
                [
                    'title' => ucwords(str_replace('_', ' ', $key)).' Visual',
                    'disk' => 'asset',
                    'filename' => basename($path),
                    'mime_type' => 'image/jpeg',
                    'size_bytes' => $sizeBytes,
                    'width' => $item['width'] ?? null,
                    'height' => $item['height'] ?? null,
                    'alt_text' => $item['alt'],
                    'caption' => $item['caption'] ?? null,
                    'is_placeholder' => true,
                ]
            );

            $mediaByPath[$path] = $media;
        }

        $programmeBySlug = [];
        foreach (SibhnContent::programmes() as $index => $item) {
            $media = $mediaByPath[$item['image']['src']] ?? null;

            $programme = Programme::withTrashed()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'number' => $item['number'],
                    'title' => $item['title'],
                    'short_title' => $item['short_title'],
                    'summary' => $item['summary'],
                    'overview' => $item['overview'],
                    'objectives' => $item['objectives'],
                    'activities' => $item['activities'],
                    'beneficiaries' => $item['beneficiaries'],
                    'sdgs' => $item['sdgs'],
                    'media_id' => $media?->id,
                    'sort_order' => $index + 1,
                    'is_published' => true,
                    'deleted_at' => null,
                ]
            );

            $programmeBySlug[$programme->slug] = $programme;
        }

        $storyBySlug = [];
        foreach (SibhnContent::stories() as $item) {
            $media = $mediaByPath[$item['image']['src']] ?? null;
            $programme = $programmeBySlug[$item['programme_slug']] ?? null;

            $story = Story::withTrashed()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'programme_id' => $programme?->id,
                    'media_id' => $media?->id,
                    'title' => $item['title'],
                    'category' => $item['category'],
                    'location' => $item['location'],
                    'excerpt' => $item['summary'],
                    'content' => implode("\n\n", $item['paragraphs']),
                    'published_label' => $item['published_label'],
                    'published_at' => $item['published_at'],
                    'status' => Story::STATUS_PUBLISHED,
                    'is_featured' => (bool) ($item['featured'] ?? false),
                    'deleted_at' => null,
                ]
            );

            $storyBySlug[$story->slug] = $story;
        }

        foreach (SibhnContent::timeline() as $index => $item) {
            $media = $mediaByPath[$item['image']['src']] ?? null;
            $programme = $programmeBySlug[$item['programme_slug'] ?? ''] ?? null;
            $story = $storyBySlug[$item['story_slug'] ?? ''] ?? null;

            ImpactRecord::withTrashed()->updateOrCreate(
                [
                    'record_type' => ImpactRecord::TYPE_TIMELINE,
                    'year' => (int) $item['year'],
                    'title' => $item['title'],
                ],
                [
                    'programme_id' => $programme?->id,
                    'story_id' => $story?->id,
                    'media_id' => $media?->id,
                    'location' => $item['location'],
                    'lga_community' => $item['location'],
                    'description' => $item['summary'],
                    'beneficiary_figure' => $item['beneficiaries'] ?? null,
                    'is_featured' => (bool) ($item['featured'] ?? false),
                    'is_published' => true,
                    'sort_order' => $index + 1,
                    'deleted_at' => null,
                ]
            );
        }

        $justice = SibhnContent::justiceIntervention();
        $justiceMedia = $mediaByPath[$justice['image']['src']] ?? null;
        $justiceProgramme = $programmeBySlug[$justice['programme_slug']] ?? null;
        $justiceStory = $storyBySlug[$justice['story_slug']] ?? null;

        ImpactRecord::withTrashed()->updateOrCreate(
            [
                'record_type' => ImpactRecord::TYPE_JUSTICE,
                'title' => $justice['title'],
            ],
            [
                'programme_id' => $justiceProgramme?->id,
                'story_id' => $justiceStory?->id,
                'media_id' => $justiceMedia?->id,
                'year' => null,
                'location' => 'Abia State, Nigeria',
                'lga_community' => 'Justice Sector Engagement',
                'description' => $justice['summary'],
                'highlights' => $justice['highlights'],
                'beneficiary_figure' => null,
                'is_featured' => true,
                'is_published' => true,
                'sort_order' => 100,
                'deleted_at' => null,
            ]
        );

        $org = SibhnContent::organisation();
        $defaultSettings = [
            ['key' => 'organisation_name', 'value' => $org['name'], 'group' => 'identity'],
            ['key' => 'organisation_acronym', 'value' => $org['acronym'], 'group' => 'identity'],
            ['key' => 'motto', 'value' => $org['motto'], 'group' => 'identity'],
            ['key' => 'established_year', 'value' => $org['established'], 'group' => 'identity'],
            ['key' => 'registration_number', 'value' => $org['registration_number'], 'group' => 'identity'],
            ['key' => 'country', 'value' => $org['country'], 'group' => 'identity'],
            ['key' => 'phone_primary', 'value' => $org['phones'][0]['raw'], 'group' => 'contact'],
            ['key' => 'phone_secondary', 'value' => $org['phones'][1]['raw'], 'group' => 'contact'],
            ['key' => 'office_1_label', 'value' => $org['offices'][0]['label'], 'group' => 'contact'],
            ['key' => 'office_1_address', 'value' => $org['offices'][0]['address'], 'group' => 'contact'],
            ['key' => 'office_2_label', 'value' => $org['offices'][1]['label'], 'group' => 'contact'],
            ['key' => 'office_2_address', 'value' => $org['offices'][1]['address'], 'group' => 'contact'],
            ['key' => 'footer_description', 'value' => 'A Nigerian non-governmental organisation advancing humanitarian service, social justice, education, healthcare, women’s empowerment, and sustainable community development.', 'group' => 'footer'],
            ['key' => 'seo_default_title', 'value' => 'Social Impact for Better Humanity Network (SIBHN)', 'group' => 'seo'],
            ['key' => 'seo_default_description', 'value' => 'Social Impact for Better Humanity Network (SIBHN) is a Nigerian non-governmental organisation committed to humanitarian service, social justice, education, healthcare, women’s empowerment, and community development.', 'group' => 'seo'],
            ['key' => 'logo_media_id', 'value' => null, 'group' => 'identity'],
            ['key' => 'social_facebook', 'value' => null, 'group' => 'social'],
            ['key' => 'social_instagram', 'value' => null, 'group' => 'social'],
            ['key' => 'social_linkedin', 'value' => null, 'group' => 'social'],
            ['key' => 'social_x', 'value' => null, 'group' => 'social'],
        ];

        foreach ($defaultSettings as $setting) {
            Setting::query()->firstOrCreate(
                ['key' => $setting['key']],
                ['value' => $setting['value'], 'group' => $setting['group']]
            );
        }
    }
}

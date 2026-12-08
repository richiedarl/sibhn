<?php

namespace Database\Seeders;

use App\Models\GalleryFolder;
use App\Models\GalleryItem;
use App\Models\Programme;
use App\Models\Story;
use App\Support\GoogleDriveFolderParser;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class OutreachGallerySeeder extends Seeder
{
    /**
     * Idempotently populate the five authentic SIBHN outreach gallery folders
     * (191 exported sRGB photos + 30 curated field video clips across 2021-2026)
     * with real Google Drive folder links and local thumbnail posters.
     */
    public function run(): void
    {
        $programmes = Programme::withTrashed()->get()->keyBy('slug');
        $stories = Story::withTrashed()->get()->keyBy('slug');
        $disk = Storage::disk('public');

        $folders = [
            [
                'slug' => '2024-imenyi',
                'dir' => '2024-imenyi',
                'name' => '2024 Imenyi Community Support Outreach',
                'description' => 'Food provisions, maternal support, educational supplies, and direct household relief in Imenyi, Bende LGA, Abia State.',
                'location' => 'Imenyi, Bende LGA, Abia State',
                'year' => 2024,
                'source_type' => GalleryFolder::SOURCE_MIXED,
                'google_drive_folder_url' => 'https://drive.google.com/drive/folders/1vvqCDEYvAfIl6M2UD4ZGoN_sJ1bvmKKL?usp=sharing',
                'programme_slug' => 'community-development-and-sustainable-development-advocacy',
                'story_slug' => 'imenyi-bende-community-support-outreach-2024',
                'show_on_home' => true,
                'show_on_impact' => true,
                'show_on_programmes' => true,
                'show_on_stories' => true,
                'sort_order' => 1,
                'preferred_cover' => 'gallery/2024-imenyi/IMG_4466.jpg',
                'featured_filenames' => ['IMG_4466.jpg', 'IMG_4468.jpg', 'IMG_4476.jpg', 'IMG_4508.jpg'],
                'videos' => [
                    [
                        'drive_id' => '1ua7ASqlJL3grKUU6LofJh7hnp098Vecc',
                        'filename' => 'IMG_4429.MOV',
                        'title' => 'Imenyi Community Provision Sorting & Packing',
                        'caption' => 'Volunteers organising rice bags, household supplies, and sanitary kits before household distribution.',
                        'featured' => true,
                    ],
                    [
                        'drive_id' => '1xp4O2kVmHMJXHo5eDpD9HCigTgrhUMSD',
                        'filename' => 'IMG_4433.MOV',
                        'title' => 'Imenyi Outreach Logistics & Volunteer Prep',
                        'caption' => 'Outreach volunteers unloading and arranging community relief packages in Imenyi.',
                        'featured' => false,
                    ],
                    [
                        'drive_id' => '1Lg71Ef5apz40cIBcmkrtH5LhFg0LRYeL',
                        'filename' => 'IMG_4440.MOV',
                        'title' => 'SIBHN Coordinators On-Site Briefing',
                        'caption' => 'Outreach leads welcoming community partners beside stacked provisions ahead of distribution.',
                        'featured' => true,
                    ],
                    [
                        'drive_id' => '1gL0l5jR4nv_lHb1JXd83OOSX-KFE4wfi',
                        'filename' => 'IMG_4447.MOV',
                        'title' => 'Women & Youth Welcome Session in Imenyi',
                        'caption' => 'Opening community dialogue with Imenyi mothers, elders, and youth leaders.',
                        'featured' => false,
                    ],
                    [
                        'drive_id' => '1VrchVom0Cjzbc7SeyD3Ke0b10E5g_wo5',
                        'filename' => 'IMG_4492.MOV',
                        'title' => 'Household Relief Parcel Handover',
                        'caption' => 'Direct distribution of food staples and essential packs to beneficiary families.',
                        'featured' => false,
                    ],
                    [
                        'drive_id' => '1KRM1bkbEus5NYFUgxgYQh5LoadoTdpQa',
                        'filename' => 'IMG_4524.MOV',
                        'title' => 'Community Dialogue & Support Distribution',
                        'caption' => 'SIBHN coordinators conversing with community members during the afternoon handover.',
                        'featured' => false,
                    ],
                    [
                        'drive_id' => '1vCnZ_QbfZCz4m_uDObVqTOYfA3kBSGZk',
                        'filename' => 'IMG_4530.MOV',
                        'title' => 'Imenyi Maternal & Child Support Engagement',
                        'caption' => 'Families and children gathering with the outreach team in Imenyi.',
                        'featured' => false,
                    ],
                    [
                        'drive_id' => '1DTyhyixC6jgdlibWmfJOF6QPQ2_YVeJa',
                        'filename' => 'IMG_4537.MOV',
                        'title' => 'Outreach Team Field Documentation',
                        'caption' => 'Capturing beneficiary participation and volunteer coordination in Imenyi.',
                        'featured' => false,
                    ],
                    [
                        'drive_id' => '1vZOeglVCggCt5pTenJ9w2aHsPsimeiUL',
                        'filename' => 'IMG_4538.MOV',
                        'title' => 'Imenyi Families Receiving Food Supplies',
                        'caption' => 'Mothers and elders receiving essential food provisions from SIBHN volunteers.',
                        'featured' => false,
                    ],
                    [
                        'drive_id' => '1kEDoPiX5ELw0Iab8lnRZ51t9Pozw2Fha',
                        'filename' => 'IMG_4539.MOV',
                        'title' => 'Community Gratitude & Field Remarks',
                        'caption' => 'Residents sharing feedback with the outreach team after relief distribution.',
                        'featured' => false,
                    ],
                    [
                        'drive_id' => '1VaLkwTKtnBewnIEcvm5bpo8HgQ1wDPCC',
                        'filename' => 'IMG_4554.MOV',
                        'title' => 'Imenyi Distribution Closing Moments',
                        'caption' => 'Final distribution wave and closing community assembly in Imenyi.',
                        'featured' => false,
                    ],
                    [
                        'drive_id' => '11IYpF969XlAtUg2drG13T0ZkxBaHooKg',
                        'filename' => 'IMG_4555.MOV',
                        'title' => 'Volunteer Team Wrap-Up in Bende LGA',
                        'caption' => 'SIBHN volunteers completing post-outreach accountability check.',
                        'featured' => false,
                    ],
                    [
                        'drive_id' => '1r5g-EBa-MStpf6jJatlIp6-tudW0Mt5S',
                        'filename' => 'IMG_4556.MOV',
                        'title' => 'Packing Remaining Provisions for Households',
                        'caption' => 'Allocating final relief bundles for vulnerable households nearby.',
                        'featured' => false,
                    ],
                    [
                        'drive_id' => '1QhxpMfWsgFDQs572fxVoJcUJ2DQ2YubC',
                        'filename' => 'IMG_4561.MOV',
                        'title' => 'Imenyi Outreach Departure Reflections',
                        'caption' => 'End-of-day field reflections following the 2024 Imenyi outreach.',
                        'featured' => false,
                    ],
                ],
            ],
            [
                'slug' => 'menstrual-hygiene',
                'dir' => 'menstrual-hygiene',
                'name' => 'Menstrual Health & Hygiene Sensitisation',
                'description' => 'Adolescent menstrual health education, stigma reduction workshops, and Softcare sanitary pad distribution at Amuzuku Girls Secondary School, Umuahia.',
                'location' => 'Amuzuku Girls Secondary School, Umuahia',
                'year' => 2026,
                'source_type' => GalleryFolder::SOURCE_MIXED,
                'google_drive_folder_url' => 'https://drive.google.com/drive/folders/1QkeBX4mvPrSMN0u_d3z1IwKCNQ9wiBai?usp=sharing',
                'programme_slug' => 'menstrual-health-and-hygiene',
                'story_slug' => 'amuzuku-girls-menstrual-health-sensitisation-2026',
                'show_on_home' => true,
                'show_on_impact' => true,
                'show_on_programmes' => true,
                'show_on_stories' => true,
                'sort_order' => 2,
                'preferred_cover' => 'gallery/menstrual-hygiene/IMG_1879.jpg',
                'featured_filenames' => ['IMG_1879.jpg', 'IMG_1868.jpg', 'IMG_1903.jpg', 'IMG_1917.jpg'],
                'videos' => [
                    [
                        'drive_id' => '1NAqQLmA4BK4VZBdg1dShWjdri-RTPEQq',
                        'filename' => '4C39BCE6-79C0-47C8-A263-204500C8E368.MP4',
                        'title' => 'Prepared Sanitary Hygiene Kits for Schoolgirls',
                        'caption' => 'Branded Softcare sanitary pad packs organised ahead of school sensitisation.',
                        'featured' => true,
                    ],
                    [
                        'drive_id' => '1KezxYpPHtMAxLP61fpdAf7TcVga6kbtt',
                        'filename' => '6B9427A8-6BA8-4312-9927-4927000E4821.MP4',
                        'title' => 'Amuzuku Girls Menstrual Hygiene Assembly',
                        'caption' => 'Health educators facilitating interactive menstrual hygiene awareness with students.',
                        'featured' => true,
                    ],
                    [
                        'drive_id' => '1L6dErY5sYxyaVh3rMKIHRpXwc7grUDAX',
                        'filename' => '9C9C329A-54A0-4176-A1ED-36E5BBEC94AA.MP4',
                        'title' => 'Practical Pad Care & Reproductive Health Session',
                        'caption' => 'Demonstrating hygienic pad usage, disposal, and self-confidence practices.',
                        'featured' => false,
                    ],
                    [
                        'drive_id' => '146QvmRGy2XLTFZ18q5m-uedAJnrxxEdx',
                        'filename' => 'IMG_1915.MOV',
                        'title' => 'Distribution of Sanitary Kits & Student Q&A',
                        'caption' => 'Students receiving monthly hygiene supplies and asking candid health questions.',
                        'featured' => false,
                    ],
                ],
            ],
            [
                'slug' => '2023-awoja',
                'dir' => '2023-awoja',
                'name' => '2023 Awoja Medical & Humanitarian Outreach',
                'description' => 'Free outdoor blood pressure and glucose screening, medical consultations, pharmacy dispensing, and family relief distribution in Awoja Community.',
                'location' => 'Awoja, Bende LGA, Abia State',
                'year' => 2023,
                'source_type' => GalleryFolder::SOURCE_MIXED,
                'google_drive_folder_url' => 'https://drive.google.com/drive/folders/11_eodK6_iylfbMeY21FOuiBvTCynVa9O?usp=drive_link',
                'programme_slug' => 'healthcare-and-community-health',
                'story_slug' => 'awoja-bende-medical-and-humanitarian-outreach-2023',
                'show_on_home' => true,
                'show_on_impact' => true,
                'show_on_programmes' => true,
                'show_on_stories' => true,
                'sort_order' => 3,
                'preferred_cover' => 'gallery/2023-awoja/IMG_3540.jpg',
                'featured_filenames' => ['IMG_3540.jpg', 'IMG_3541.jpg', 'IMG_3542.jpg', 'D4CF6DB0-2EF4-4D22-BAAA-BB6414865709.jpg'],
                'videos' => [
                    [
                        'local_path' => 'videos/awoja-2023-relief-preparation.mp4',
                        'local_thumb_path' => 'gallery/video_thumbs/drive-17M4nhb5akAvDu25nI3LyvVaEW5-T36IG.jpg',
                        'filename' => 'IMG_3545.mp4',
                        'title' => 'Awoja Outreach Medical & Relief Preparation (Local MP4)',
                        'caption' => 'On-site mobilisation of clinical screening desks and family relief packages in Awoja.',
                        'featured' => true,
                    ],
                    [
                        'drive_id' => '1Ho0xZHFBRBGUX0JcD3cbt2OTd2NmYy_4',
                        'filename' => 'filtered-6907F387-16A3-4507-B576-11F41FB27384.mp4',
                        'title' => 'Awoja Field Outreach Highlight Reel',
                        'caption' => 'Comprehensive highlights from clinical check-ups and community support in Awoja.',
                        'featured' => true,
                    ],
                    [
                        'drive_id' => '1mBYFUJGsX4XneDe3OyF_eu_Y9xzB2QSZ',
                        'filename' => 'filtered-D05E1566-24D5-4376-BE68-739D5887913C.mp4',
                        'title' => 'Awoja Medical Outreach — Field Vitals & Diagnostic Desk',
                        'caption' => 'Medical volunteers checking residents’ vital signs and blood glucose outdoors.',
                        'featured' => true,
                    ],
                    [
                        'drive_id' => '1irmmkSLhUMlNGXmTyjatjCQyoAFWOlq_',
                        'filename' => 'IMG_3536.MOV',
                        'title' => 'Addressing Awoja Mothers, Elders and Youth',
                        'caption' => 'Outreach coordinator engaging seated community members prior to consultations.',
                        'featured' => false,
                    ],
                    [
                        'drive_id' => '1f0o_LF5x0FS5GiEdjNBFWDe90h62l9gq',
                        'filename' => 'IMG_3554.MOV',
                        'title' => 'Community Food & Provision Handover in Awoja',
                        'caption' => 'Volunteers distributing food parcels to elders and vulnerable households.',
                        'featured' => false,
                    ],
                    [
                        'drive_id' => '1gRm8xdlPzVL72sOt5WAxJZLacCYrBb82',
                        'filename' => 'IMG_3555.MOV',
                        'title' => 'Free Consultation & Medicine Dispensing Queue',
                        'caption' => 'Residents consulting volunteer nurses and pharmacists in Awoja.',
                        'featured' => false,
                    ],
                    [
                        'drive_id' => '1Dl-lG8ImxBfklunAgG0OwHURmKesjXV9',
                        'filename' => 'IMG_3556.MOV',
                        'title' => 'Outreach Clinicians Assisting Elderly Residents',
                        'caption' => 'Prioritised health screening and care support for older residents.',
                        'featured' => false,
                    ],
                    [
                        'drive_id' => '1Jq2MgsPrLAOWlJpyusCBTTTEBYwx1zVL',
                        'filename' => 'IMG_3564.MOV',
                        'title' => 'Vital Signs Screening & Health Counselling',
                        'caption' => 'One-on-one blood pressure counselling and nutrition advice.',
                        'featured' => false,
                    ],
                    [
                        'drive_id' => '17dJ0CSQFC4P_NkhDSrStiQPECnAStnoT',
                        'filename' => 'IMG_3565.MOV',
                        'title' => 'Awoja Volunteer Welfare Distribution Line',
                        'caption' => 'Coordinated team flow handing out household relief supplies.',
                        'featured' => false,
                    ],
                    [
                        'drive_id' => '1qKFm_5I4yseGPVUJXL_OMBV9wsbdIAz-',
                        'filename' => 'IMG_3573.MOV',
                        'title' => 'Community Mothers & Children Field Engagement',
                        'caption' => 'Warm community interaction beside the outdoor medical station.',
                        'featured' => false,
                    ],
                    [
                        'drive_id' => '1VuzP5ggIpMoyPWiqxsNhP6zWxzCFnKzE',
                        'filename' => 'IMG_3590.MOV',
                        'title' => 'Awoja Relief Package Handover',
                        'caption' => 'Volunteers handing packaged rice and essentials to families.',
                        'featured' => false,
                    ],
                    [
                        'drive_id' => '1H_9FOyMaPtOP_hhAgPfjDQy0Te6s-FKU',
                        'filename' => 'IMG_3591.MOV',
                        'title' => 'Closing Moments at Awoja Community Outreach',
                        'caption' => 'Wrap-up scene after serving Awoja mothers, elders, and youth.',
                        'featured' => false,
                    ],
                ],
            ],
            [
                'slug' => '2022-ohokobe',
                'dir' => '2022-ohokobe',
                'name' => '2022 Ohokobe Afara Christmas Outreach',
                'description' => 'Seasonal food staples, rice sacks, clothing, and household welfare outreach in Ohokobe Afara Community, Umuahia.',
                'location' => 'Ohokobe Afara, Umuahia, Abia State',
                'year' => 2022,
                'source_type' => GalleryFolder::SOURCE_MIXED,
                'google_drive_folder_url' => 'https://drive.google.com/drive/folders/1OgAcIDQX1FCaUBJVWXCxz-fvI666j2YJ?usp=sharing',
                'programme_slug' => 'humanitarian-assistance-and-social-welfare',
                'story_slug' => 'ohokobe-afara-christmas-humanitarian-outreach-2022',
                'show_on_home' => false,
                'show_on_impact' => true,
                'show_on_programmes' => true,
                'show_on_stories' => true,
                'sort_order' => 4,
                'preferred_cover' => 'gallery/2022-ohokobe/IMG_20221224_121941.jpg',
                'featured_filenames' => ['IMG_20221224_121941.jpg', 'IMG-20221224-WA0006.jpg', 'IMG-20221224-WA0014.jpg'],
                'videos' => [
                    [
                        'drive_id' => '1hAUID14-djenwwEcbfCGFJ8Q_Zd2nDfj',
                        'filename' => 'VID_20221224_131404.mp4',
                        'title' => 'Ohokobe Afara Christmas Food & Relief Distribution',
                        'caption' => 'Community gathering and festive household provision sharing in Ohokobe Afara.',
                        'featured' => true,
                    ],
                ],
            ],
            [
                'slug' => '2021-ohiya',
                'dir' => '2021-ohiya',
                'name' => '2021 Ohiya Humanitarian & Skills Outreach',
                'description' => 'Foundational SIBHN outreach delivering family food provisions, children support, and community empowerment in Ohiya, Umuahia.',
                'location' => 'Ohiya, Umuahia, Abia State',
                'year' => 2021,
                'source_type' => GalleryFolder::SOURCE_LOCAL,
                'google_drive_folder_url' => null,
                'programme_slug' => 'humanitarian-assistance-and-social-welfare',
                'story_slug' => 'ohiya-humanitarian-and-skills-empowerment-2021',
                'show_on_home' => false,
                'show_on_impact' => true,
                'show_on_programmes' => true,
                'show_on_stories' => true,
                'sort_order' => 5,
                'preferred_cover' => 'gallery/2021-ohiya/DSC_1287.jpg',
                'featured_filenames' => [],
                'videos' => [],
            ],
        ];

        foreach ($folders as $spec) {
            $imageFiles = collect($disk->files("gallery/{$spec['dir']}"))
                ->filter(static fn (string $path): bool => preg_match('/\.(jpe?g|png|webp)$/i', $path) === 1)
                ->values()
                ->all();

            natsort($imageFiles);
            $imageFiles = array_values($imageFiles);

            $coverPath = ($spec['preferred_cover'] && $disk->exists($spec['preferred_cover']))
                ? $spec['preferred_cover']
                : ($imageFiles[0] ?? null);

            $driveId = $spec['google_drive_folder_url']
                ? (GoogleDriveFolderParser::parseFolderUrl($spec['google_drive_folder_url'])['id'] ?? null)
                : null;

            $folder = GalleryFolder::withTrashed()->updateOrCreate(
                ['slug' => $spec['slug']],
                [
                    'name' => $spec['name'],
                    'description' => $spec['description'],
                    'location' => $spec['location'],
                    'year' => $spec['year'],
                    'source_type' => $spec['source_type'],
                    'google_drive_folder_url' => $spec['google_drive_folder_url'],
                    'google_drive_folder_id' => $driveId,
                    'programme_id' => $programmes[$spec['programme_slug']]?->id,
                    'story_id' => $stories[$spec['story_slug']]?->id,
                    'cover_image_path' => $coverPath,
                    'show_on_home' => $spec['show_on_home'],
                    'show_on_impact' => $spec['show_on_impact'],
                    'show_on_programmes' => $spec['show_on_programmes'],
                    'show_on_stories' => $spec['show_on_stories'],
                    'is_published' => true,
                    'sort_order' => $spec['sort_order'],
                    'last_synced_at' => now(),
                    'last_sync_status' => 'Seeded locally ('.count($imageFiles).' photos, '.count($spec['videos']).' videos)',
                ]
            );

            if ($folder->trashed()) {
                $folder->restore();
            }

            $featuredList = $spec['featured_filenames'];
            $sort = 1;

            foreach ($imageFiles as $relPath) {
                $basename = basename($relPath);
                $fullPath = $disk->path($relPath);
                $dimensions = @getimagesize($fullPath);
                $width = is_array($dimensions) ? (int) $dimensions[0] : 1200;
                $height = is_array($dimensions) ? (int) $dimensions[1] : 900;

                $isFeatured = in_array($basename, $featuredList, true) || ($sort <= 2 && empty($featuredList));
                $shortLabel = Str::of(pathinfo($basename, PATHINFO_FILENAME))
                    ->replace(['_', '-'], ' ')
                    ->trim();

                GalleryItem::query()->updateOrCreate(
                    [
                        'gallery_folder_id' => $folder->id,
                        'local_path' => $relPath,
                    ],
                    [
                        'title' => "{$spec['name']} — Frame {$sort}",
                        'original_filename' => $basename,
                        'caption' => "Field photograph ({$shortLabel}) from {$spec['name']} in {$spec['location']}.",
                        'media_type' => GalleryItem::TYPE_IMAGE,
                        'source_type' => GalleryItem::SOURCE_LOCAL,
                        'local_thumb_path' => $relPath,
                        'mime_type' => 'image/jpeg',
                        'width' => $width,
                        'height' => $height,
                        'is_visible' => true,
                        'is_featured' => $isFeatured,
                        'sort_order' => $sort,
                    ]
                );

                $sort++;
            }

            foreach ($spec['videos'] as $video) {
                $isLocalVideo = ! empty($video['local_path']) && $disk->exists($video['local_path']);
                $driveFileId = $video['drive_id'] ?? null;

                $thumbRelPath = $video['local_thumb_path'] ?? null;
                if ($thumbRelPath === null && $driveFileId !== null) {
                    $candidate = "gallery/video_thumbs/drive-{$driveFileId}.jpg";
                    if ($disk->exists($candidate)) {
                        $thumbRelPath = $candidate;
                    }
                }

                $lookup = $isLocalVideo
                    ? ['gallery_folder_id' => $folder->id, 'local_path' => $video['local_path']]
                    : ['gallery_folder_id' => $folder->id, 'drive_file_id' => $driveFileId];

                GalleryItem::query()->updateOrCreate(
                    $lookup,
                    [
                        'title' => $video['title'],
                        'original_filename' => $video['filename'],
                        'caption' => $video['caption'],
                        'media_type' => GalleryItem::TYPE_VIDEO,
                        'source_type' => $isLocalVideo ? GalleryItem::SOURCE_LOCAL : GalleryItem::SOURCE_GOOGLE_DRIVE,
                        'local_path' => $isLocalVideo ? $video['local_path'] : null,
                        'local_thumb_path' => $thumbRelPath,
                        'drive_file_id' => $driveFileId,
                        'external_url' => $driveFileId ? "https://drive.google.com/file/d/{$driveFileId}/view" : null,
                        'embed_url' => $driveFileId ? "https://drive.google.com/file/d/{$driveFileId}/preview" : null,
                        'thumb_url' => $driveFileId ? "https://drive.google.com/thumbnail?id={$driveFileId}&sz=w900" : null,
                        'mime_type' => $isLocalVideo ? 'video/mp4' : 'video/quicktime',
                        'width' => 1280,
                        'height' => 720,
                        'is_visible' => true,
                        'is_featured' => (bool) ($video['featured'] ?? false),
                        'sort_order' => $sort,
                    ]
                );

                $sort++;
            }
        }
    }
}

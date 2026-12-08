<?php

namespace Database\Seeders;

use App\Models\ImpactRecord;
use App\Models\Media;
use App\Models\Programme;
use App\Models\Setting;
use App\Models\Story;
use App\Models\Video;
use App\Support\VideoPlatform;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class OutreachMediaSeeder extends Seeder
{
    /**
     * Idempotently populate genuine SIBHN outreach photographs, converted HEIC/MOV assets,
     * public section hero bindings, and verified field videos across 2021-2026 interventions.
     */
    public function run(): void
    {
        $this->cleanupTestVideos();

        $mediaMap = $this->seedMediaAssets();

        $this->bindSiteHeroMedia($mediaMap);
        $this->bindProgrammeMedia($mediaMap);
        $this->bindStoryMedia($mediaMap);
        $this->bindImpactMedia($mediaMap);
        $this->seedOutreachVideos($mediaMap);
    }

    private function cleanupTestVideos(): void
    {
        $testVideos = Video::withTrashed()
            ->where(static function ($query): void {
                $query->where('title', 'Avengers')
                    ->orWhere(static function ($nested): void {
                        $nested->where('title', 'Another')
                            ->where('external_video_id', '1VuzP5ggIpMoyPWiqxsNhP6zWxzCFnKzE');
                    });
            })
            ->get();

        foreach ($testVideos as $video) {
            $thumb = $video->thumbnail;
            $video->forceDelete();

            if ($thumb !== null && str_starts_with($thumb->path, 'media/')) {
                Storage::disk($thumb->disk === 'public' ? 'public' : 'local')->delete($thumb->path);
                $thumb->delete();
            }
        }

        foreach (['media/fd808e5e-6613-430a-b103-ac3fe5781528.jpg', 'media/3ab09a74-81a5-4c0d-ab1e-39e1a36caed5.jpg'] as $stalePath) {
            $staleMedia = Media::query()->where('path', $stalePath)->first();
            if ($staleMedia !== null && $staleMedia->usageCount() === 0) {
                Storage::disk('public')->delete($stalePath);
                $staleMedia->delete();
            }
        }
    }

    /**
     * @return array<string, Media>
     */
    private function seedMediaAssets(): array
    {
        $catalog = [
            // 2021 Ohiya Humanitarian & Skills Empowerment Outreach
            [
                'path' => 'media/outreach/2021_ohiya/ohiya-2021-relief-distribution.jpg',
                'title' => 'Ohiya 2021 Relief Distribution',
                'alt_text' => 'SIBHN volunteers distributing household relief supplies to mothers and children indoors during the 2021 Ohiya outreach',
                'caption' => 'Humanitarian relief distribution to families and children in Ohiya Community, 2021.',
            ],
            [
                'path' => 'media/outreach/2021_ohiya/ohiya-2021-children-outreach.jpg',
                'title' => 'Ohiya 2021 Mothers and Children Gathering',
                'alt_text' => 'Mothers and young children gathered under shelter during the 2021 Ohiya humanitarian outreach',
                'caption' => 'Community families welcomed at the 2021 Ohiya Humanitarian and Skills Empowerment Outreach.',
            ],
            [
                'path' => 'media/outreach/2021_ohiya/ohiya-2021-coordinator-briefing.jpg',
                'title' => 'Ohiya 2021 Volunteer Coordination',
                'alt_text' => 'SIBHN volunteers welcoming residents inside the Ohiya community venue during the 2021 outreach',
                'caption' => 'Coordinators engaging beneficiaries at Ohiya, 2021.',
            ],
            [
                'path' => 'media/outreach/2021_ohiya/ohiya-2021-team-portrait.jpg',
                'title' => 'Ohiya 2021 Outreach Team Portrait',
                'alt_text' => 'SIBHN volunteer outreach team standing outdoors in white foundation shirts in Ohiya, 2021',
                'caption' => 'SIBHN field volunteer team during the 2021 Ohiya outreach.',
            ],

            // 2022 Ohokobe Afara Christmas Humanitarian Outreach
            [
                'path' => 'media/outreach/2022_ohokobe/ohokobe-2022-sorting-supplies.jpg',
                'title' => 'Ohokobe Afara 2022 Relief Sorting',
                'alt_text' => 'SIBHN volunteers sorting food provisions, rice and household items on a table inside the Ohokobe Afara hall in December 2022',
                'caption' => 'Volunteers preparing humanitarian food parcels during the 2022 Christmas outreach at Ohokobe Afara.',
            ],
            [
                'path' => 'media/outreach/2022_ohokobe/ohokobe-2022-christmas-provisions.jpg',
                'title' => 'Ohokobe Afara 2022 Provisions Display',
                'alt_text' => 'SIBHN volunteer arranging bags of rice, cartons of noodles, beverages and school supplies in Ohokobe Afara, December 2022',
                'caption' => 'Food staples and educational provisions prepared for families in Ohokobe Afara, Umuahia South.',
            ],
            [
                'path' => 'media/outreach/2022_ohokobe/ohokobe-2022-food-relief-display.jpg',
                'title' => 'Ohokobe Afara 2022 Staple Supplies',
                'alt_text' => 'Stacks of rice sacks, food cartons and outreach bags lined outside the Ohokobe Afara outreach venue',
                'caption' => 'Community Christmas food relief stock in Ohokobe Afara, 2022.',
            ],

            // 2023 Awoja Medical & Humanitarian Outreach
            [
                'path' => 'media/outreach/2023_awoja/awoja-2023-medical-humanitarian-team.jpg',
                'title' => 'Awoja 2023 Medical and Volunteer Team',
                'alt_text' => 'SIBHN volunteers and healthcare personnel in outreach shirts and vests gathered outdoors in Awoja Community, Bende LGA',
                'caption' => 'Healthcare professionals and SIBHN field coordinators during the 2023 Awoja Medical and Humanitarian Outreach.',
            ],
            [
                'path' => 'media/outreach/2023_awoja/awoja-2023-medical-consultation-card.jpg',
                'title' => 'Awoja 2023 Outdoor Medical Screening',
                'alt_text' => 'Clinicians conducting free diagnostic and health consultations for residents outdoors in Awoja Community, 2023',
                'caption' => 'Clinicians providing free blood glucose, blood pressure and medical consultations in Awoja, Bende LGA.',
            ],
            [
                'path' => 'media/outreach/2023_awoja/awoja-2023-vitals-screening-card.jpg',
                'title' => 'Awoja 2023 Community Health Check',
                'alt_text' => 'Residents queuing calmly for medical vitals checks staffed by masked SIBHN clinicians in Awoja',
                'caption' => 'Community members receiving vital-signs screening during the 2023 Awoja medical intervention.',
            ],
            [
                'path' => 'media/outreach/2023_awoja/awoja-2023-relief-handover-card.jpg',
                'title' => 'Awoja 2023 Humanitarian Relief Distribution',
                'alt_text' => 'SIBHN volunteer handing packaged household food relief to residents in Awoja Community, 2023',
                'caption' => 'Direct food and household provision handover to residents in Awoja, 2023.',
            ],
            [
                'path' => 'media/outreach/2023_awoja/awoja-2023-relief-packing-thumb.jpg',
                'title' => 'Awoja 2023 Relief Parcel Preparation Thumbnail',
                'alt_text' => 'SIBHN outreach team unpacking noodles, sanitary pads and food items for residents in Awoja',
                'caption' => 'Field footage poster showing volunteer parcel packing at Awoja Community, 2023.',
            ],

            // 2024 Imenyi Community Support Outreach
            [
                'path' => 'media/outreach/2024_imenyi/imenyi-2024-community-dialogue.jpg',
                'title' => 'Imenyi 2024 Community Dialogue and Engagement',
                'alt_text' => 'SIBHN coordinator engaging elders, women and children outdoors in Imenyi Community, Bende LGA',
                'caption' => 'Warm dialogue between SIBHN coordinators and Imenyi Community residents during the 2024 outreach.',
            ],
            [
                'path' => 'media/outreach/2024_imenyi/imenyi-2024-women-children-outreach.jpg',
                'title' => 'Imenyi 2024 Women and Children Outreach',
                'alt_text' => 'SIBHN volunteer speaking with seated mothers, elders and children during the 2024 Imenyi community outreach',
                'caption' => 'Elders, mothers and young children gathered for community support in Imenyi, Bende LGA.',
            ],
            [
                'path' => 'media/outreach/2024_imenyi/imenyi-2024-direct-distribution.jpg',
                'title' => 'Imenyi 2024 Direct Relief Handover',
                'alt_text' => 'Community mothers and children receiving supplies from a SIBHN coordinator in Imenyi, 2024',
                'caption' => 'Direct distribution of relief and clothing support in Imenyi Community, 2024.',
            ],
            [
                'path' => 'media/outreach/2024_imenyi/imenyi-2024-community-briefing.jpg',
                'title' => 'Imenyi 2024 Seated Community Briefing',
                'alt_text' => 'SIBHN coordinator addressing seated families outdoors during the 2024 Imenyi outreach',
                'caption' => 'Interactive community briefing with residents during the 2024 Imenyi outreach.',
            ],
            [
                'path' => 'media/outreach/2024_imenyi/imenyi-2024-relief-supplies.jpg',
                'title' => 'Imenyi 2024 Food and Hygiene Supplies',
                'alt_text' => 'SIBHN volunteers sorting bags of rice, exercise books and sanitary pads in Imenyi, 2024',
                'caption' => 'Food staples, exercise books and hygiene packs prepared in Imenyi, Bende LGA.',
            ],
            [
                'path' => 'media/outreach/2024_imenyi/imenyi-2024-coordinators-field.jpg',
                'title' => 'Imenyi 2024 Field Coordinators Planning',
                'alt_text' => 'Two SIBHN field coordinators conferring beside relief provisions in Imenyi Community, 2024',
                'caption' => 'Field coordinators overseeing outreach logistics alongside Imenyi residents, 2024.',
            ],

            // Menstrual Health & Hygiene Sensitisation Outreach
            [
                'path' => 'media/outreach/menstrual_hygiene/menstrual-team-softcare-supplies.jpg',
                'title' => 'Menstrual Health Outreach Team and Sanitary Supplies',
                'alt_text' => 'Five SIBHN coordinators wearing purple foundation shirts behind cartons of Softcare sanitary pads',
                'caption' => 'SIBHN coordinators with sanitary pad packs ahead of the secondary school menstrual health sensitisation.',
            ],
            [
                'path' => 'media/outreach/menstrual_hygiene/menstrual-sensitisation-assembly.jpg',
                'title' => 'Menstrual Health Classroom Sensitisation Assembly',
                'alt_text' => 'Nigerian secondary school girls in pink uniforms seated attentively inside a classroom during SIBHN menstrual health education',
                'caption' => 'Female secondary school students attending SIBHN’s menstrual health and hygiene education session.',
            ],
            [
                'path' => 'media/outreach/menstrual_hygiene/menstrual-coordinators-presentation.jpg',
                'title' => 'Menstrual Health Facilitators Leading Class Talk',
                'alt_text' => 'Two SIBHN coordinators in purple shirts speaking with a microphone beside Softcare sanitary pad boxes at the chalkboard',
                'caption' => 'SIBHN facilitators leading adolescent hygiene education at the front of the classroom.',
            ],
            [
                'path' => 'media/outreach/menstrual_hygiene/menstrual-hygiene-engagement.jpg',
                'title' => 'Menstrual Health Student Q&A Session',
                'alt_text' => 'SIBHN outreach team engaging female secondary school students during an interactive hygiene dialogue',
                'caption' => 'Interactive student dialogue dismantling period stigma and building hygiene confidence.',
            ],
            [
                'path' => 'media/outreach/menstrual_hygiene/menstrual-classroom-students.jpg',
                'title' => 'Secondary School Girls Education Workshop',
                'alt_text' => 'Secondary school girls seated in rows participating in SIBHN school sensitisation programme',
                'caption' => 'Students participating in school-based girl-child education and hygiene outreach.',
            ],

            // Video Poster Thumbnails
            [
                'path' => 'media/outreach/video_thumbs/imenyi-2024-community-address-thumb.jpg',
                'title' => 'Video Poster: Imenyi 2024 Community Address',
                'alt_text' => 'SIBHN volunteers addressing gathered elders, mothers and children outdoors in Imenyi, 2024',
                'caption' => 'Still frame from Imenyi Community Support Outreach video recording, 2024.',
            ],
            [
                'path' => 'media/outreach/video_thumbs/awoja-2023-medical-screening-thumb.jpg',
                'title' => 'Video Poster: Awoja 2023 Medical Screening',
                'alt_text' => 'Volunteer clinician checking a resident outdoors in Awoja Community surrounded by children and elders',
                'caption' => 'Still frame from Awoja free medical consultation video recording, 2023.',
            ],
            [
                'path' => 'media/outreach/video_thumbs/menstrual-classroom-talk-thumb.jpg',
                'title' => 'Video Poster: Classroom Menstrual Hygiene Talk',
                'alt_text' => 'SIBHN facilitator in purple foundation shirt speaking on microphone at school chalkboard',
                'caption' => 'Still frame from secondary school menstrual health sensitisation video.',
            ],
            [
                'path' => 'media/outreach/video_thumbs/ohokobe-2022-hall-address-thumb.jpg',
                'title' => 'Video Poster: Ohokobe Afara 2022 Town Hall Address',
                'alt_text' => 'SIBHN coordinator addressing seated elderly residents inside the Ohokobe Afara community hall, 2022',
                'caption' => 'Still frame from 2022 Christmas Humanitarian Outreach in Ohokobe Afara.',
            ],
            [
                'path' => 'media/outreach/video_thumbs/imenyi-2024-clothing-support-thumb.jpg',
                'title' => 'Video Poster: Imenyi 2024 Clothing Distribution',
                'alt_text' => 'Volunteer fitting children’s clothing with mothers in Imenyi Community, 2024',
                'caption' => 'Still frame from Imenyi clothing and family support distribution, 2024.',
            ],
            [
                'path' => 'media/outreach/video_thumbs/imenyi-2024-relief-packing-thumb.jpg',
                'title' => 'Video Poster: Imenyi 2024 Relief Sorting',
                'alt_text' => 'Volunteers sorting rice, books and sanitary pad cartons in Imenyi, 2024',
                'caption' => 'Still frame from Imenyi outreach relief packing, 2024.',
            ],
            [
                'path' => 'media/outreach/video_thumbs/imenyi-2024-coordinators-briefing-thumb.jpg',
                'title' => 'Video Poster: Imenyi 2024 Coordinators Briefing',
                'alt_text' => 'Two SIBHN coordinators smiling beside relief goods during the 2024 Imenyi outreach',
                'caption' => 'Still frame from Imenyi field coordinators briefing, 2024.',
            ],
            [
                'path' => 'media/outreach/video_thumbs/awoja-2023-vitals-table-thumb.jpg',
                'title' => 'Video Poster: Awoja 2023 Vitals Table',
                'alt_text' => 'Clinicians wearing masks and gloves reviewing medical supplies at Awoja consultation table',
                'caption' => 'Still frame from Awoja field diagnostic desk video, 2023.',
            ],
            [
                'path' => 'media/outreach/video_thumbs/awoja-2023-community-address-thumb.jpg',
                'title' => 'Video Poster: Awoja 2023 Community Address',
                'alt_text' => 'SIBHN coordinator speaking outdoors with seated Awoja mothers and children',
                'caption' => 'Still frame from Awoja community welcome address, 2023.',
            ],
            [
                'path' => 'media/outreach/video_thumbs/awoja-2023-relief-distribution-thumb.jpg',
                'title' => 'Video Poster: Awoja 2023 Provision Handover',
                'alt_text' => 'Volunteer bending to hand food items directly to elderly resident in Awoja, 2023',
                'caption' => 'Still frame from Awoja food provision distribution, 2023.',
            ],
            [
                'path' => 'media/outreach/video_thumbs/menstrual-sanitary-kits-thumb.jpg',
                'title' => 'Video Poster: Prepared Menstrual Hygiene Packs',
                'alt_text' => 'Prepared individual Softcare sanitary pad packs labeled with SIBHN logos arranged before distribution',
                'caption' => 'Still frame showing individual schoolgirl sanitary pad kits.',
            ],
        ];

        $disk = Storage::disk('public');
        $map = [];

        foreach ($catalog as $entry) {
            $relPath = $entry['path'];
            if (! $disk->exists($relPath)) {
                continue;
            }

            $fullPath = $disk->path($relPath);
            $sizeBytes = (int) filesize($fullPath);
            $dimensions = @getimagesize($fullPath);
            $width = is_array($dimensions) ? (int) $dimensions[0] : 1200;
            $height = is_array($dimensions) ? (int) $dimensions[1] : 900;

            $media = Media::query()->updateOrCreate(
                ['path' => $relPath],
                [
                    'title' => $entry['title'],
                    'disk' => 'public',
                    'filename' => basename($relPath),
                    'mime_type' => 'image/jpeg',
                    'size_bytes' => $sizeBytes,
                    'width' => $width,
                    'height' => $height,
                    'alt_text' => $entry['alt_text'],
                    'caption' => $entry['caption'],
                    'is_placeholder' => false,
                ]
            );

            $map[$relPath] = $media;
        }

        return $map;
    }

    /**
     * @param  array<string, Media>  $mediaMap
     */
    private function bindSiteHeroMedia(array $mediaMap): void
    {
        $bindings = [
            'media_hero_id' => 'media/outreach/2024_imenyi/imenyi-2024-community-dialogue.jpg',
            'media_community_health_id' => 'media/outreach/2023_awoja/awoja-2023-medical-humanitarian-team.jpg',
            'media_girl_child_education_id' => 'media/outreach/menstrual_hygiene/menstrual-team-softcare-supplies.jpg',
            'media_community_development_id' => 'media/outreach/2024_imenyi/imenyi-2024-women-children-outreach.jpg',
        ];

        foreach ($bindings as $key => $path) {
            if (isset($mediaMap[$path])) {
                Setting::setValue($key, (string) $mediaMap[$path]->id, 'media');
            }
        }
    }

    /**
     * @param  array<string, Media>  $mediaMap
     */
    private function bindProgrammeMedia(array $mediaMap): void
    {
        $bindings = [
            'humanitarian-assistance-and-social-welfare' => 'media/outreach/2022_ohokobe/ohokobe-2022-sorting-supplies.jpg',
            'girl-child-education' => 'media/outreach/menstrual_hygiene/menstrual-sensitisation-assembly.jpg',
            'healthcare-and-community-health' => 'media/outreach/2023_awoja/awoja-2023-medical-consultation-card.jpg',
            'menstrual-health-and-hygiene' => 'media/outreach/menstrual_hygiene/menstrual-coordinators-presentation.jpg',
            'civic-education-and-democratic-participation' => 'media/outreach/2024_imenyi/imenyi-2024-women-children-outreach.jpg',
            'community-development-and-sustainable-development-advocacy' => 'media/outreach/2024_imenyi/imenyi-2024-coordinators-field.jpg',
        ];

        foreach ($bindings as $slug => $path) {
            if (! isset($mediaMap[$path])) {
                continue;
            }

            Programme::withTrashed()
                ->where('slug', $slug)
                ->update(['media_id' => $mediaMap[$path]->id]);
        }
    }

    /**
     * @param  array<string, Media>  $mediaMap
     */
    private function bindStoryMedia(array $mediaMap): void
    {
        $bindings = [
            'amuzuku-girls-menstrual-health-sensitisation-2026' => 'media/outreach/menstrual_hygiene/menstrual-team-softcare-supplies.jpg',
            'awoja-bende-medical-and-humanitarian-outreach-2023' => 'media/outreach/2023_awoja/awoja-2023-medical-consultation-card.jpg',
            'imenyi-bende-community-support-outreach-2024' => 'media/outreach/2024_imenyi/imenyi-2024-women-children-outreach.jpg',
            'ohokobe-afara-christmas-humanitarian-outreach-2022' => 'media/outreach/2022_ohokobe/ohokobe-2022-sorting-supplies.jpg',
            'ohiya-humanitarian-and-skills-empowerment-2021' => 'media/outreach/2021_ohiya/ohiya-2021-relief-distribution.jpg',
        ];

        foreach ($bindings as $slug => $path) {
            if (! isset($mediaMap[$path])) {
                continue;
            }

            Story::withTrashed()
                ->where('slug', $slug)
                ->update(['media_id' => $mediaMap[$path]->id]);
        }
    }

    /**
     * @param  array<string, Media>  $mediaMap
     */
    private function bindImpactMedia(array $mediaMap): void
    {
        $timelineBindings = [
            2021 => 'media/outreach/2021_ohiya/ohiya-2021-children-outreach.jpg',
            2022 => 'media/outreach/2022_ohokobe/ohokobe-2022-sorting-supplies.jpg',
            2023 => 'media/outreach/2023_awoja/awoja-2023-medical-humanitarian-team.jpg',
            2024 => 'media/outreach/2024_imenyi/imenyi-2024-direct-distribution.jpg',
            2026 => 'media/outreach/menstrual_hygiene/menstrual-sensitisation-assembly.jpg',
        ];

        foreach ($timelineBindings as $year => $path) {
            if (! isset($mediaMap[$path])) {
                continue;
            }

            ImpactRecord::withTrashed()
                ->where('record_type', ImpactRecord::TYPE_TIMELINE)
                ->where('year', $year)
                ->update(['media_id' => $mediaMap[$path]->id]);
        }
    }

    /**
     * @param  array<string, Media>  $mediaMap
     */
    private function seedOutreachVideos(array $mediaMap): void
    {
        $programmes = Programme::withTrashed()->get()->keyBy('slug');
        $stories = Story::withTrashed()->get()->keyBy('slug');
        $impacts = ImpactRecord::withTrashed()
            ->where('record_type', ImpactRecord::TYPE_TIMELINE)
            ->get()
            ->keyBy('year');

        $driveVideos = [
            [
                'title' => 'Imenyi Community Support & Dialogue — Bende LGA',
                'description' => 'Field coordinators welcoming and addressing mothers, elders and children outdoors during the 2024 Imenyi Community Support Outreach in Bende LGA.',
                'drive_id' => '1vCnZ_QbfZCz4m_uDObVqTOYfA3kBSGZk',
                'year' => 2024,
                'date' => '2024-12-20',
                'programme' => 'community-development-and-sustainable-development-advocacy',
                'story' => 'imenyi-bende-community-support-outreach-2024',
                'impact_year' => 2024,
                'thumb' => 'media/outreach/2024_imenyi/imenyi-2024-women-children-outreach.jpg',
                'home' => true,
                'impact' => true,
                'prog_index' => true,
                'prog_detail' => true,
                'story_index' => true,
                'story_detail' => true,
                'featured' => true,
                'sort' => 1,
            ],
            [
                'title' => 'Free Medical Consultation & Health Screening in Awoja',
                'description' => 'Volunteer clinicians conducting outdoor consultations and health screening for residents in Awoja Community, Bende LGA.',
                'drive_id' => '1Ho0xZHFBRBGUX0JcD3cbt2OTd2NmYy_4',
                'year' => 2023,
                'date' => '2023-12-22',
                'programme' => 'healthcare-and-community-health',
                'story' => 'awoja-bende-medical-and-humanitarian-outreach-2023',
                'impact_year' => 2023,
                'thumb' => 'media/outreach/2023_awoja/awoja-2023-medical-consultation-card.jpg',
                'home' => true,
                'impact' => true,
                'prog_index' => true,
                'prog_detail' => true,
                'story_index' => true,
                'story_detail' => true,
                'featured' => true,
                'sort' => 2,
            ],
            [
                'title' => 'Classroom Menstrual Health & Hygiene Sensitisation Session',
                'description' => 'SIBHN facilitator leading menstrual hygiene education with female secondary school students ahead of sanitary pad kit distribution.',
                'drive_id' => '146QvmRGy2XLTFZ18q5m-uedAJnrxxEdx',
                'year' => 2026,
                'date' => '2026-03-14',
                'programme' => 'menstrual-health-and-hygiene',
                'story' => 'amuzuku-girls-menstrual-health-sensitisation-2026',
                'impact_year' => 2026,
                'thumb' => 'media/outreach/menstrual_hygiene/menstrual-hygiene-engagement.jpg',
                'home' => true,
                'impact' => true,
                'prog_index' => true,
                'prog_detail' => true,
                'story_index' => true,
                'story_detail' => true,
                'featured' => true,
                'sort' => 3,
            ],
            [
                'title' => 'Christmas Humanitarian Outreach Address — Ohokobe Afara',
                'description' => 'Coordinator addressing seated elders and community members inside the Ohokobe Afara venue during the 2022 Christmas humanitarian relief outreach.',
                'drive_id' => '1hAUID14-djenwwEcbfCGFJ8Q_Zd2nDfj',
                'year' => 2022,
                'date' => '2022-12-24',
                'programme' => 'humanitarian-assistance-and-social-welfare',
                'story' => 'ohokobe-afara-christmas-humanitarian-outreach-2022',
                'impact_year' => 2022,
                'thumb' => 'media/outreach/2022_ohokobe/ohokobe-2022-sorting-supplies.jpg',
                'home' => true,
                'impact' => true,
                'prog_index' => false,
                'prog_detail' => true,
                'story_index' => true,
                'story_detail' => true,
                'featured' => false,
                'sort' => 5,
            ],
            [
                'title' => 'Distributing Children’s Clothing & Household Support in Imenyi',
                'description' => 'Volunteers assisting mothers and children directly with clothing and household essentials during the 2024 Imenyi outreach.',
                'drive_id' => '1vZOeglVCggCt5pTenJ9w2aHsPsimeiUL',
                'year' => 2024,
                'date' => '2024-12-20',
                'programme' => 'community-development-and-sustainable-development-advocacy',
                'story' => 'imenyi-bende-community-support-outreach-2024',
                'impact_year' => 2024,
                'thumb' => 'media/outreach/video_thumbs/imenyi-2024-clothing-support-thumb.jpg',
                'home' => false,
                'impact' => true,
                'prog_index' => false,
                'prog_detail' => true,
                'story_index' => false,
                'story_detail' => true,
                'featured' => false,
                'sort' => 6,
            ],
            [
                'title' => 'Sorting Food Staples, Books & Sanitary Packs in Imenyi',
                'description' => 'SIBHN team organising sacks of grain, exercise books and sanitary hygiene packs ready for distribution in Imenyi Community.',
                'drive_id' => '1VrchVom0Cjzbc7SeyD3Ke0b10E5g_wo5',
                'year' => 2024,
                'date' => '2024-12-20',
                'programme' => 'humanitarian-assistance-and-social-welfare',
                'story' => 'imenyi-bende-community-support-outreach-2024',
                'impact_year' => 2024,
                'thumb' => 'media/outreach/video_thumbs/imenyi-2024-relief-packing-thumb.jpg',
                'home' => false,
                'impact' => false,
                'prog_index' => false,
                'prog_detail' => true,
                'story_index' => false,
                'story_detail' => true,
                'featured' => false,
                'sort' => 7,
            ],
            [
                'title' => 'SIBHN Coordinators On-Site Briefing — Imenyi 2024',
                'description' => 'Outreach leads welcoming community partners beside stacked provisions ahead of distribution in Imenyi, Bende LGA.',
                'drive_id' => '1Lg71Ef5apz40cIBcmkrtH5LhFg0LRYeL',
                'year' => 2024,
                'date' => '2024-12-20',
                'programme' => 'community-development-and-sustainable-development-advocacy',
                'story' => 'imenyi-bende-community-support-outreach-2024',
                'impact_year' => 2024,
                'thumb' => 'media/outreach/video_thumbs/imenyi-2024-coordinators-briefing-thumb.jpg',
                'home' => false,
                'impact' => false,
                'prog_index' => false,
                'prog_detail' => true,
                'story_index' => false,
                'story_detail' => true,
                'featured' => false,
                'sort' => 8,
            ],
            [
                'title' => 'Awoja Medical Outreach — Field Vitals & Diagnostic Desk',
                'description' => 'Masked medical volunteers checking residents’ vital signs and blood glucose levels outdoors in Awoja Community.',
                'drive_id' => '1mBYFUJGsX4XneDe3OyF_eu_Y9xzB2QSZ',
                'year' => 2023,
                'date' => '2023-12-22',
                'programme' => 'healthcare-and-community-health',
                'story' => 'awoja-bende-medical-and-humanitarian-outreach-2023',
                'impact_year' => 2023,
                'thumb' => 'media/outreach/2023_awoja/awoja-2023-vitals-screening-card.jpg',
                'home' => false,
                'impact' => true,
                'prog_index' => false,
                'prog_detail' => true,
                'story_index' => false,
                'story_detail' => true,
                'featured' => false,
                'sort' => 9,
            ],
            [
                'title' => 'Addressing Awoja Mothers, Elders and Youth Before Distribution',
                'description' => 'Outreach coordinator engaging seated community members outdoors at the start of the 2023 Awoja intervention.',
                'drive_id' => '1irmmkSLhUMlNGXmTyjatjCQyoAFWOlq_',
                'year' => 2023,
                'date' => '2023-12-22',
                'programme' => 'healthcare-and-community-health',
                'story' => 'awoja-bende-medical-and-humanitarian-outreach-2023',
                'impact_year' => 2023,
                'thumb' => 'media/outreach/2023_awoja/awoja-2023-medical-humanitarian-team.jpg',
                'home' => false,
                'impact' => false,
                'prog_index' => false,
                'prog_detail' => true,
                'story_index' => false,
                'story_detail' => true,
                'featured' => false,
                'sort' => 10,
            ],
            [
                'title' => 'Community Food & Provision Handover in Awoja',
                'description' => 'Volunteers distributing food parcels directly to residents and elderly community members in Awoja.',
                'drive_id' => '1f0o_LF5x0FS5GiEdjNBFWDe90h62l9gq',
                'year' => 2023,
                'date' => '2023-12-22',
                'programme' => 'humanitarian-assistance-and-social-welfare',
                'story' => 'awoja-bende-medical-and-humanitarian-outreach-2023',
                'impact_year' => 2023,
                'thumb' => 'media/outreach/2023_awoja/awoja-2023-relief-handover-card.jpg',
                'home' => false,
                'impact' => false,
                'prog_index' => false,
                'prog_detail' => true,
                'story_index' => false,
                'story_detail' => true,
                'featured' => false,
                'sort' => 11,
            ],
            [
                'title' => 'Prepared Sanitary Hygiene Kits for Schoolgirls',
                'description' => 'Branded individual Softcare sanitary pad packs organised ahead of SIBHN’s menstrual health school outreach.',
                'drive_id' => '1NAqQLmA4BK4VZBdg1dShWjdri-RTPEQq',
                'year' => 2026,
                'date' => '2026-03-14',
                'programme' => 'girl-child-education',
                'story' => 'amuzuku-girls-menstrual-health-sensitisation-2026',
                'impact_year' => 2026,
                'thumb' => 'media/outreach/menstrual_hygiene/menstrual-team-softcare-supplies.jpg',
                'home' => false,
                'impact' => true,
                'prog_index' => false,
                'prog_detail' => true,
                'story_index' => false,
                'story_detail' => true,
                'featured' => false,
                'sort' => 12,
            ],
        ];

        foreach ($driveVideos as $item) {
            $driveUrl = VideoPlatform::watchUrl(VideoPlatform::PROVIDER_GOOGLE_DRIVE, $item['drive_id']);
            $thumbMedia = $mediaMap[$item['thumb']] ?? null;

            Video::withTrashed()->updateOrCreate(
                [
                    'provider' => Video::PROVIDER_GOOGLE_DRIVE,
                    'external_video_id' => $item['drive_id'],
                ],
                [
                    'title' => $item['title'],
                    'description' => $item['description'],
                    'video_url' => $driveUrl,
                    'google_drive_url' => $driveUrl,
                    'google_drive_file_id' => $item['drive_id'],
                    'uploaded_video_disk' => null,
                    'uploaded_video_path' => null,
                    'uploaded_original_filename' => null,
                    'uploaded_mime_type' => null,
                    'uploaded_file_size' => null,
                    'thumbnail_media_id' => $thumbMedia?->id,
                    'intervention_year' => $item['year'],
                    'intervention_date' => $item['date'],
                    'programme_id' => $programmes[$item['programme']]?->id ?? null,
                    'story_id' => $stories[$item['story']]?->id ?? null,
                    'impact_record_id' => $impacts[$item['impact_year']]?->id ?? null,
                    'show_on_home' => $item['home'],
                    'show_on_impact' => $item['impact'],
                    'show_on_programmes_index' => $item['prog_index'],
                    'show_on_programme_detail' => $item['prog_detail'],
                    'show_on_stories_index' => $item['story_index'],
                    'show_on_story_detail' => $item['story_detail'],
                    'is_featured' => $item['featured'],
                    'status' => Video::STATUS_PUBLISHED,
                    'sort_order' => $item['sort'],
                    'deleted_at' => null,
                ]
            );
        }

        // Seed the transcoded local MOV -> MP4 upload from public/images/2023_awuja_outreach/IMG_3545.MOV
        $uploadPath = 'videos/awoja-2023-relief-preparation.mp4';
        if (Storage::disk('public')->exists($uploadPath)) {
            $thumbMedia = $mediaMap['media/outreach/2023_awoja/awoja-2023-relief-handover-card.jpg'] ?? null;

            Video::withTrashed()->updateOrCreate(
                [
                    'provider' => Video::PROVIDER_UPLOAD,
                    'uploaded_video_path' => $uploadPath,
                ],
                [
                    'title' => 'Awoja Outreach Relief & Sanitary Parcel Preparation',
                    'description' => 'Direct field clip from the 2023 Awoja intervention showing volunteers unboxing noodles, grains and sanitary pads for families.',
                    'video_url' => null,
                    'external_video_id' => null,
                    'google_drive_url' => null,
                    'google_drive_file_id' => null,
                    'uploaded_video_disk' => 'public',
                    'uploaded_original_filename' => 'IMG_3545.mp4',
                    'uploaded_mime_type' => 'video/mp4',
                    'uploaded_file_size' => (int) Storage::disk('public')->size($uploadPath),
                    'thumbnail_media_id' => $thumbMedia?->id,
                    'intervention_year' => 2023,
                    'intervention_date' => '2023-12-22',
                    'programme_id' => $programmes['healthcare-and-community-health']?->id ?? null,
                    'story_id' => $stories['awoja-bende-medical-and-humanitarian-outreach-2023']?->id ?? null,
                    'impact_record_id' => $impacts[2023]?->id ?? null,
                    'show_on_home' => false,
                    'show_on_impact' => true,
                    'show_on_programmes_index' => false,
                    'show_on_programme_detail' => true,
                    'show_on_stories_index' => false,
                    'show_on_story_detail' => true,
                    'is_featured' => false,
                    'status' => Video::STATUS_PUBLISHED,
                    'sort_order' => 4,
                    'deleted_at' => null,
                ]
            );
        }
    }
}

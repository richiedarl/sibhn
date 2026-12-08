<?php

namespace App\Data;

/**
 * Structured, CMS-ready repository for SIBHN public website content.
 *
 * Replace entries or swap methods for Eloquent queries in Milestone 3 (CMS)
 * without altering controller contracts or Blade presentation templates.
 */
final class SibhnContent
{
    /**
     * Core verified organisational profile and contact metadata.
     *
     * @return array<string, mixed>
     */
    public static function organisation(): array
    {
        return [
            'name' => 'Social Impact for Better Humanity Network',
            'acronym' => 'SIBHN',
            'motto' => 'Leaving a Lasting Legacy Through Service to Humanity.',
            'established' => '2019',
            'registration_number' => '8543930',
            'country' => 'Nigeria',
            'offices' => [
                [
                    'label' => 'Agbama Office',
                    'address' => 'No. 5 Area 5, Agbama Housing Estate, Umuahia, Abia State',
                ],
                [
                    'label' => 'Secretariat Road Office',
                    'address' => 'No. 38 House of Assembly / Secretariat Road, Umuahia, Abia State',
                ],
            ],
            'phones' => [
                [
                    'display' => '0803 477 4609',
                    'raw' => '08034774609',
                    'href' => 'tel:+2348034774609',
                ],
                [
                    'display' => '0806 350 7043',
                    'raw' => '08063507043',
                    'href' => 'tel:+2348063507043',
                ],
            ],
        ];
    }

    /**
     * Centralised media references so genuine SIBHN photography can be swapped in one place.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function media(): array
    {
        return [
            'hero' => [
                'src' => 'images/placeholders/hero-outreach.jpg',
                'alt' => 'Conceptual illustration of Nigerian community members and outreach coordinators gathered outdoors in dialogue',
                'caption' => 'Illustrative community outreach visual; genuine SIBHN field photography takes precedence when configured.',
                'width' => 1376,
                'height' => 768,
                'is_placeholder' => true,
            ],
            'womens_empowerment' => [
                'src' => 'images/placeholders/womens-empowerment.jpg',
                'alt' => 'Conceptual illustration representing Nigerian women collaborating in a practical skills acquisition workshop',
                'caption' => 'Illustrative skills workshop scene representing women’s empowerment programmes; field photography pending.',
                'width' => 1200,
                'height' => 896,
                'is_placeholder' => true,
            ],
            'community_health' => [
                'src' => 'images/placeholders/community-health.jpg',
                'alt' => 'Conceptual illustration of community health volunteers consulting with residents outdoors',
                'caption' => 'Illustrative community health visual; field photography pending.',
                'width' => 1200,
                'height' => 896,
                'is_placeholder' => true,
            ],
            'girl_child_education' => [
                'src' => 'images/placeholders/girl-child-education.jpg',
                'alt' => 'Conceptual illustration of Nigerian secondary school girls participating in an educational sensitisation session',
                'caption' => 'Illustrative school sensitisation visual; field photography pending.',
                'width' => 1200,
                'height' => 896,
                'is_placeholder' => true,
            ],
            'social_justice' => [
                'src' => 'images/placeholders/social-justice.jpg',
                'alt' => 'Conceptual illustration representing civic dialogue on human rights and justice-sector reform',
                'caption' => 'Illustrative civic and justice-sector visual; field photography pending.',
                'width' => 1200,
                'height' => 896,
                'is_placeholder' => true,
            ],
            'community_development' => [
                'src' => 'images/placeholders/community-development.jpg',
                'alt' => 'Conceptual illustration of community members and organisers planning local development initiatives outdoors',
                'caption' => 'Illustrative community development visual; field photography pending.',
                'width' => 1200,
                'height' => 896,
                'is_placeholder' => true,
            ],
        ];
    }

    /**
     * All eight core areas of intervention.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function programmes(): array
    {
        $media = self::media();

        return [
            [
                'slug' => 'humanitarian-assistance-and-social-welfare',
                'number' => '01',
                'title' => 'Humanitarian Assistance and Social Welfare',
                'short_title' => 'Humanitarian Assistance',
                'summary' => 'Direct relief, seasonal support, and essential welfare interventions for vulnerable households and underserved communities.',
                'overview' => 'SIBHN responds to immediate household vulnerability through organised community welfare outreaches, relief distribution, and direct social support across rural and urban communities in Abia State.',
                'objectives' => [
                    'Alleviate acute hardship among vulnerable families, older persons, and underserved households.',
                    'Mobilise compassionate, community-rooted humanitarian support during critical seasons and times of need.',
                    'Connect vulnerable residents to practical welfare, health, and livelihood opportunities.',
                ],
                'activities' => [
                    'Seasonal community humanitarian outreaches, including the 2022 Christmas outreach in Ohokobe Afara, Umuahia.',
                    'Community-wide relief and household support distributions in Ohiya (2021), Awoja (2023), Imenyi (2024), and Ndoru (2025).',
                    'Direct community needs engagement alongside local leaders and volunteers.',
                ],
                'beneficiaries' => 'Vulnerable households, widows, older adults, and underserved rural and peri-urban families, including over 60 beneficiaries reached during the 2022 Ohokobe Afara Christmas outreach.',
                'sdgs' => ['SDG 1', 'SDG 2', 'SDG 10'],
                'image' => $media['hero'],
                'related_stories' => [
                    'ohokobe-afara-christmas-humanitarian-outreach-2022',
                    'ndoru-womens-empowerment-and-humanitarian-outreach-2025',
                ],
            ],
            [
                'slug' => 'womens-economic-empowerment',
                'number' => '02',
                'title' => "Women's Economic Empowerment",
                'short_title' => "Women's Empowerment",
                'summary' => 'Practical vocational skills acquisition and enterprise readiness enabling women to build resilient, dignified livelihoods.',
                'overview' => 'Economic independence strengthens entire households. SIBHN equips women with hands-on production skills and basic livelihood support so they can generate steady income and participate fully in community life.',
                'objectives' => [
                    'Equip women with practical, marketable production skills requiring low startup barriers.',
                    'Strengthen household economic resilience and reduce income vulnerability among women.',
                    'Combine vocational training with direct humanitarian encouragement in underserved communities.',
                ],
                'activities' => [
                    'Practical skills acquisition training in liquid soap and custard production during the 2025 Ndoru, Ikwano LGA outreach.',
                    'Community-based skills empowerment sessions initiated in Ohiya (2021) and expanded across Abia State.',
                    'Peer-supported enterprise orientation for women participants.',
                ],
                'beneficiaries' => 'Women across rural and semi-urban communities, including over 100 women trained during the 2025 Women\'s Empowerment and Humanitarian Outreach in Ndoru, Ikwano LGA.',
                'sdgs' => ['SDG 1', 'SDG 5', 'SDG 8'],
                'image' => $media['womens_empowerment'],
                'related_stories' => [
                    'ndoru-womens-empowerment-and-humanitarian-outreach-2025',
                    'ohiya-humanitarian-and-skills-empowerment-2021',
                ],
            ],
            [
                'slug' => 'girl-child-education',
                'number' => '03',
                'title' => 'Girl-Child Education',
                'short_title' => 'Girl-Child Education',
                'summary' => 'Advocacy, school-based sensitisation, and supportive interventions that help girls stay in school and thrive academically.',
                'overview' => 'SIBHN champions equal educational opportunity for girls by engaging secondary schools, addressing practical barriers to attendance, and promoting safe, supportive learning environments.',
                'objectives' => [
                    'Promote uninterrupted schooling and academic confidence among adolescent girls.',
                    'Address health, social, and economic barriers that contribute to school absenteeism.',
                    'Engage educators, parents, and community stakeholders in protecting girls\' right to education.',
                ],
                'activities' => [
                    'School-based educational and health sensitisation outreaches, including engagement at Amuzuku Girls Secondary School, Umuahia (2026).',
                    'Community advocacy underscoring the long-term value of educating the girl child.',
                    'Collaboration with school leadership on student welfare awareness.',
                ],
                'beneficiaries' => 'Adolescent girls in public secondary schools, educators, and families across host communities.',
                'sdgs' => ['SDG 4', 'SDG 5', 'SDG 10'],
                'image' => $media['girl_child_education'],
                'related_stories' => [
                    'amuzuku-girls-menstrual-health-sensitisation-2026',
                ],
            ],
            [
                'slug' => 'healthcare-and-community-health',
                'number' => '04',
                'title' => 'Healthcare and Community Health',
                'short_title' => 'Healthcare & Medical Outreach',
                'summary' => 'Free community medical outreaches, basic health screening, and preventive health awareness for underserved populations.',
                'overview' => 'Access to timely primary healthcare remains out of reach for many rural residents. SIBHN organises community medical outreaches that bring basic consultations, health checks, and preventive guidance closer to people.',
                'objectives' => [
                    'Expand access to essential primary medical consultations in underserved communities.',
                    'Encourage early detection and preventive health awareness among rural residents.',
                    'Partner with volunteer medical professionals to deliver compassionate community care.',
                ],
                'activities' => [
                    'Free community medical outreach during the 2023 Humanitarian Outreach in Awoja Community, Bende LGA.',
                    'Preventive health education integrated into broader community support visits.',
                    'Coordination with healthcare practitioners for community-level screening and guidance.',
                ],
                'beneficiaries' => 'Rural residents, elders, women, and children with limited healthcare access, including over 200 beneficiaries reached through the 2023 Awoja free medical outreach.',
                'sdgs' => ['SDG 3', 'SDG 10', 'SDG 17'],
                'image' => $media['community_health'],
                'related_stories' => [
                    'awoja-bende-medical-and-humanitarian-outreach-2023',
                ],
            ],
            [
                'slug' => 'menstrual-health-and-hygiene',
                'number' => '05',
                'title' => 'Menstrual Health and Hygiene',
                'short_title' => 'Menstrual Health & Hygiene',
                'summary' => 'Dignified menstrual hygiene education and school sensitisation helping adolescent girls manage menstruation safely and without stigma.',
                'overview' => 'Menstrual health is central to health, dignity, and school attendance. SIBHN delivers accurate, age-appropriate sensitisation in secondary schools to dispel stigma and promote safe hygiene practices.',
                'objectives' => [
                    'Provide accurate, stigma-free menstrual health education for adolescent schoolgirls.',
                    'Support safe menstrual hygiene practices that protect health and school attendance.',
                    'Foster open, supportive school conversations around adolescent wellbeing.',
                ],
                'activities' => [
                    'Menstrual Health and Hygiene Sensitisation Outreach at Amuzuku Girls Secondary School, Umuahia (2026).',
                    'Interactive student guidance sessions on hygiene management and self-care.',
                    'School-community dialogue supporting dignity for adolescent girls.',
                ],
                'beneficiaries' => 'Adolescent female students in secondary schools and participating school communities.',
                'sdgs' => ['SDG 3', 'SDG 4', 'SDG 5'],
                'image' => $media['girl_child_education'],
                'related_stories' => [
                    'amuzuku-girls-menstrual-health-sensitisation-2026',
                ],
            ],
            [
                'slug' => 'social-justice-human-rights-and-gender-equality',
                'number' => '06',
                'title' => 'Social Justice, Human Rights and Gender Equality',
                'short_title' => 'Social Justice & Human Rights',
                'summary' => 'Rights advocacy, access-to-justice interventions, and gender equality initiatives protecting the dignity of vulnerable citizens.',
                'overview' => 'Humanitarian service must be paired with justice. SIBHN engages justice-sector mechanisms and community rights advocacy to uphold human dignity, promote gender equality, and support access to fair legal processes.',
                'objectives' => [
                    'Advance access to justice for vulnerable and indigent individuals in detention or legal distress.',
                    'Promote awareness of fundamental human rights and gender equality within communities.',
                    'Collaborate with legal and institutional actors to strengthen fair treatment under the law.',
                ],
                'activities' => [
                    'Engagement in prison decongestion efforts to address prolonged pre-trial and vulnerable detention cases.',
                    'Participation in the Police Duty Solicitors Scheme to support early access to legal representation.',
                    'Community advocacy on human rights protection and gender equity.',
                ],
                'beneficiaries' => 'Indigent detainees, vulnerable individuals seeking legal protection, women, and marginalised community members.',
                'sdgs' => ['SDG 5', 'SDG 10', 'SDG 16'],
                'image' => $media['social_justice'],
                'related_stories' => [
                    'justice-sector-prison-decongestion-and-pdss',
                ],
            ],
            [
                'slug' => 'civic-education-and-democratic-participation',
                'number' => '07',
                'title' => 'Civic Education and Democratic Participation',
                'short_title' => 'Civic Education',
                'summary' => 'Public enlightenment and civic engagement empowering citizens to understand their rights, responsibilities, and democratic voice.',
                'overview' => 'Strong communities depend on informed citizens. SIBHN promotes civic literacy and peaceful democratic participation so everyday people can engage constructively with public institutions and local governance.',
                'objectives' => [
                    'Strengthen citizens\' understanding of civic rights, duties, and democratic processes.',
                    'Encourage inclusive, peaceful participation in community and public decision-making.',
                    'Support accountability and constructive dialogue between residents and public institutions.',
                ],
                'activities' => [
                    'Community civic awareness discussions and public enlightenment engagements.',
                    'Youth and women inclusion advocacy in civic and community spaces.',
                    'Collaboration with civil society peers on democratic awareness initiatives.',
                ],
                'beneficiaries' => 'Youth, women, community leaders, and everyday citizens across participating local government areas.',
                'sdgs' => ['SDG 10', 'SDG 16', 'SDG 17'],
                'image' => $media['social_justice'],
                'related_stories' => [
                    'justice-sector-prison-decongestion-and-pdss',
                ],
            ],
            [
                'slug' => 'community-development-and-sustainable-development-advocacy',
                'number' => '08',
                'title' => 'Community Development and Sustainable Development Advocacy',
                'short_title' => 'Community Development & SDGs',
                'summary' => 'Participatory grassroots development and SDG-aligned advocacy built around community ownership and lasting impact.',
                'overview' => 'Lasting change requires local ownership. SIBHN partners directly with communities in Abia State to design practical interventions aligned with the United Nations Sustainable Development Goals.',
                'objectives' => [
                    'Support participatory grassroots initiatives that respond to verified local priorities.',
                    'Align local humanitarian and empowerment programmes with the UN Sustainable Development Goals.',
                    'Build multi-stakeholder partnerships for sustainable community progress.',
                ],
                'activities' => [
                    'Sustained community support engagements in Imenyi, Bende LGA (2024) and neighbouring communities.',
                    'Stakeholder consultations with traditional, civic, educational, and institutional partners.',
                    'Cross-cutting SDG advocacy linking poverty reduction, health, education, and justice.',
                ],
                'beneficiaries' => 'Rural and peri-urban communities, local associations, and partner community institutions.',
                'sdgs' => ['SDG 1', 'SDG 8', 'SDG 17'],
                'image' => $media['community_development'],
                'related_stories' => [
                    'imenyi-bende-community-support-outreach-2024',
                ],
            ],
        ];
    }

    /**
     * Find a single programme by slug.
     *
     * @return array<string, mixed>|null
     */
    public static function findProgramme(string $slug): ?array
    {
        foreach (self::programmes() as $programme) {
            if ($programme['slug'] === $slug) {
                return $programme;
            }
        }

        return null;
    }

    /**
     * Chronological track record of documented SIBHN outreaches (2021-2026).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function timeline(): array
    {
        $media = self::media();

        return [
            [
                'year' => '2021',
                'title' => 'Humanitarian and Skills Empowerment Outreach',
                'location' => 'Ohiya, Umuahia, Abia State',
                'beneficiaries' => null,
                'summary' => 'Delivered direct community humanitarian relief alongside introductory practical skills empowerment to strengthen household self-reliance.',
                'programme_slug' => 'womens-economic-empowerment',
                'story_slug' => 'ohiya-humanitarian-and-skills-empowerment-2021',
                'image' => $media['community_development'],
            ],
            [
                'year' => '2022',
                'title' => 'Christmas Humanitarian Outreach',
                'location' => 'Ohokobe Afara, Umuahia, Abia State',
                'beneficiaries' => 'Over 60 beneficiaries reached',
                'summary' => 'Seasonal welfare outreach supporting vulnerable residents and families in Ohokobe Afara with essential humanitarian assistance.',
                'programme_slug' => 'humanitarian-assistance-and-social-welfare',
                'story_slug' => 'ohokobe-afara-christmas-humanitarian-outreach-2022',
                'image' => $media['hero'],
            ],
            [
                'year' => '2023',
                'title' => 'Humanitarian & Free Medical Outreach',
                'location' => 'Awoja Community, Bende LGA, Abia State',
                'beneficiaries' => 'Over 200 beneficiaries reached',
                'summary' => 'Combined community humanitarian support with a free medical outreach providing consultations and care to residents of Awoja Community.',
                'programme_slug' => 'healthcare-and-community-health',
                'story_slug' => 'awoja-bende-medical-and-humanitarian-outreach-2023',
                'image' => $media['community_health'],
            ],
            [
                'year' => '2024',
                'title' => 'Community Support Outreach',
                'location' => 'Imenyi, Bende LGA, Abia State',
                'beneficiaries' => null,
                'summary' => 'Grassroots community support intervention engaging residents of Imenyi in welfare support and sustainable community dialogue.',
                'programme_slug' => 'community-development-and-sustainable-development-advocacy',
                'story_slug' => 'imenyi-bende-community-support-outreach-2024',
                'image' => $media['community_development'],
            ],
            [
                'year' => '2025',
                'title' => "Women's Empowerment and Humanitarian Outreach",
                'location' => 'Ndoru, Ikwano LGA, Abia State',
                'beneficiaries' => 'Over 100 women reached',
                'summary' => 'Featured skills acquisition and humanitarian outreach providing hands-on training in liquid soap and custard production alongside community welfare support.',
                'programme_slug' => 'womens-economic-empowerment',
                'story_slug' => 'ndoru-womens-empowerment-and-humanitarian-outreach-2025',
                'featured' => true,
                'image' => $media['womens_empowerment'],
            ],
            [
                'year' => '2026',
                'title' => 'Menstrual Health and Hygiene Sensitisation Outreach',
                'location' => 'Amuzuku Girls Secondary School, Umuahia, Abia State',
                'beneficiaries' => null,
                'summary' => 'School-based sensitisation outreach equipping adolescent girls with practical menstrual health knowledge, hygiene awareness, and confidence.',
                'programme_slug' => 'menstrual-health-and-hygiene',
                'story_slug' => 'amuzuku-girls-menstrual-health-sensitisation-2026',
                'image' => $media['girl_child_education'],
            ],
        ];
    }

    /**
     * Featured justice-sector intervention documented separately from annual outreaches.
     *
     * @return array<string, mixed>
     */
    public static function justiceIntervention(): array
    {
        $media = self::media();

        return [
            'eyebrow' => 'Featured Justice-Sector Intervention',
            'title' => 'Prison Decongestion & Police Duty Solicitors Scheme Engagement',
            'summary' => 'Beyond community relief and skills training, SIBHN engages the justice sector through prison decongestion initiatives and participation in the Police Duty Solicitors Scheme (PDSS), helping safeguard due process and access to legal support for vulnerable persons.',
            'highlights' => [
                'Supporting prison decongestion efforts to address prolonged pre-trial detention and vulnerable cases.',
                'Engaging with the Police Duty Solicitors Scheme to reinforce early access to legal representation.',
                'Advancing human rights, fair treatment, and dignity within Nigeria\'s justice system.',
            ],
            'programme_slug' => 'social-justice-human-rights-and-gender-equality',
            'story_slug' => 'justice-sector-prison-decongestion-and-pdss',
            'image' => $media['social_justice'],
        ];
    }

    /**
     * United Nations Sustainable Development Goals prioritised by SIBHN.
     *
     * @return array<int, array<string, string>>
     */
    public static function sdgs(): array
    {
        return [
            ['number' => '1', 'code' => 'SDG 1', 'title' => 'No Poverty', 'focus' => 'Skills acquisition and household welfare support'],
            ['number' => '2', 'code' => 'SDG 2', 'title' => 'Zero Hunger', 'focus' => 'Seasonal and community humanitarian food relief'],
            ['number' => '3', 'code' => 'SDG 3', 'title' => 'Good Health and Well-being', 'focus' => 'Free rural medical outreaches and menstrual hygiene education'],
            ['number' => '4', 'code' => 'SDG 4', 'title' => 'Quality Education', 'focus' => 'Girl-child education advocacy and school sensitisation'],
            ['number' => '5', 'code' => 'SDG 5', 'title' => 'Gender Equality', 'focus' => "Women's economic empowerment and gender rights advocacy"],
            ['number' => '8', 'code' => 'SDG 8', 'title' => 'Decent Work and Economic Growth', 'focus' => 'Practical enterprise training in soap and custard production'],
            ['number' => '10', 'code' => 'SDG 10', 'title' => 'Reduced Inequalities', 'focus' => 'Serving vulnerable, rural, and marginalised populations'],
            ['number' => '16', 'code' => 'SDG 16', 'title' => 'Peace, Justice and Strong Institutions', 'focus' => 'Prison decongestion, PDSS engagement, and civic literacy'],
            ['number' => '17', 'code' => 'SDG 17', 'title' => 'Partnerships for the Goals', 'focus' => 'Collaborating with agencies, schools, professionals, and CSOs'],
        ];
    }

    /**
     * Structured stories and updates grounded strictly in documented activities.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function stories(): array
    {
        $media = self::media();

        return [
            [
                'slug' => 'ndoru-womens-empowerment-and-humanitarian-outreach-2025',
                'title' => "Over 100 Women Equipped with Production Skills at SIBHN's 2025 Ndoru Outreach",
                'category' => "Women's Economic Empowerment",
                'programme_slug' => 'womens-economic-empowerment',
                'published_at' => '2025-06-18',
                'published_label' => '2025 Outreach Update',
                'location' => 'Ndoru, Ikwano LGA, Abia State',
                'featured' => true,
                'summary' => 'SIBHN convened women across Ndoru, Ikwano LGA for a combined humanitarian and practical skills acquisition outreach focused on liquid soap and custard production.',
                'image' => $media['womens_empowerment'],
                'paragraphs' => [
                    'In 2025, Social Impact for Better Humanity Network (SIBHN) carried out a flagship Women\'s Empowerment and Humanitarian Outreach in Ndoru, Ikwano Local Government Area of Abia State.',
                    'Recognising that sustainable household resilience requires both immediate care and practical livelihood skills, the outreach placed hands-on economic empowerment at its centre. Participants received practical skills acquisition training in liquid soap production and custard production — everyday household products with steady local demand.',
                    'More than 100 women participated in the programme, gaining practical production exposure designed to support small-scale income generation alongside community humanitarian assistance.',
                    'The Ndoru intervention reflects SIBHN\'s commitment to pairing compassion with capability, ensuring women in rural communities can build dignified livelihoods that benefit entire families.',
                ],
            ],
            [
                'slug' => 'amuzuku-girls-menstrual-health-sensitisation-2026',
                'title' => 'Menstrual Health and Hygiene Sensitisation at Amuzuku Girls Secondary School',
                'category' => 'Menstrual Health & Girl-Child Education',
                'programme_slug' => 'menstrual-health-and-hygiene',
                'published_at' => '2026-03-12',
                'published_label' => '2026 Outreach Update',
                'location' => 'Amuzuku Girls Secondary School, Umuahia, Abia State',
                'featured' => false,
                'summary' => 'SIBHN engaged students at Amuzuku Girls Secondary School in Umuahia with practical menstrual hygiene education to support health, dignity, and uninterrupted schooling.',
                'image' => $media['girl_child_education'],
                'paragraphs' => [
                    'In 2026, SIBHN visited Amuzuku Girls Secondary School in Umuahia for a dedicated Menstrual Health and Hygiene Sensitisation Outreach.',
                    'Adolescent girls frequently face stigma and gaps in accurate hygiene information that can undermine confidence and classroom participation. The sensitisation session created an open, respectful learning space where students engaged directly with practical guidance on menstrual health and hygiene management.',
                    'By bringing menstrual health awareness directly into secondary schools, SIBHN reinforces both its healthcare and girl-child education mandates, helping young women remain confident and present in the classroom.',
                ],
            ],
            [
                'slug' => 'justice-sector-prison-decongestion-and-pdss',
                'title' => 'Advancing Access to Justice Through Prison Decongestion and PDSS Engagement',
                'category' => 'Social Justice & Human Rights',
                'programme_slug' => 'social-justice-human-rights-and-gender-equality',
                'published_at' => '2025-11-04',
                'published_label' => 'Justice Sector Focus',
                'location' => 'Abia State',
                'featured' => false,
                'summary' => 'An overview of SIBHN\'s justice-sector engagement supporting prison decongestion efforts and participation in the Police Duty Solicitors Scheme.',
                'image' => $media['social_justice'],
                'paragraphs' => [
                    'SIBHN\'s work extends beyond material relief into the protection of fundamental human rights and fair access to justice.',
                    'Through dedicated engagement in prison decongestion initiatives and the Police Duty Solicitors Scheme (PDSS), SIBHN contributes to collaborative efforts aimed at reducing prolonged pre-trial detention and improving early legal support for indigent persons.',
                    'These interventions reflect SIBHN\'s alignment with Sustainable Development Goal 16 — promoting peace, justice, and strong institutions — and underscore the organisation\'s belief that human dignity requires both social care and legal protection.',
                ],
            ],
            [
                'slug' => 'awoja-bende-medical-and-humanitarian-outreach-2023',
                'title' => 'Free Medical Care and Humanitarian Support Reach Over 200 Residents in Awoja',
                'category' => 'Healthcare & Community Health',
                'programme_slug' => 'healthcare-and-community-health',
                'published_at' => '2023-08-22',
                'published_label' => '2023 Outreach Archive',
                'location' => 'Awoja Community, Bende LGA, Abia State',
                'featured' => false,
                'summary' => 'In 2023, SIBHN delivered a combined humanitarian and free medical outreach in Awoja Community, Bende LGA, reaching more than 200 community members.',
                'image' => $media['community_health'],
                'paragraphs' => [
                    'During its 2023 outreach in Awoja Community, Bende Local Government Area of Abia State, SIBHN brought together humanitarian relief and essential primary medical outreach services.',
                    'More than 200 beneficiaries received support through the free medical outreach, addressing pressing health needs in a community where distance and cost often delay care.',
                    'The Awoja outreach remains one of SIBHN\'s milestone rural health interventions, demonstrating the impact of community-centred medical partnerships.',
                ],
            ],
            [
                'slug' => 'imenyi-bende-community-support-outreach-2024',
                'title' => 'Grassroots Community Support Outreach in Imenyi, Bende LGA',
                'category' => 'Community Development',
                'programme_slug' => 'community-development-and-sustainable-development-advocacy',
                'published_at' => '2024-07-15',
                'published_label' => '2024 Outreach Archive',
                'location' => 'Imenyi, Bende LGA, Abia State',
                'featured' => false,
                'summary' => 'SIBHN continued its rural community engagement in Bende LGA with a 2024 Community Support Outreach in Imenyi.',
                'image' => $media['community_development'],
                'paragraphs' => [
                    'Building on earlier rural engagements in Bende Local Government Area, SIBHN conducted a Community Support Outreach in Imenyi in 2024.',
                    'The visit focused on standing alongside local households through practical support and community dialogue, strengthening partnerships for inclusive local development.',
                ],
            ],
            [
                'slug' => 'ohokobe-afara-christmas-humanitarian-outreach-2022',
                'title' => 'Seasonal Compassion: Over 60 Beneficiaries Reached in Ohokobe Afara',
                'category' => 'Humanitarian Assistance',
                'programme_slug' => 'humanitarian-assistance-and-social-welfare',
                'published_at' => '2022-12-23',
                'published_label' => '2022 Outreach Archive',
                'location' => 'Ohokobe Afara, Umuahia, Abia State',
                'featured' => false,
                'summary' => 'SIBHN\'s 2022 Christmas humanitarian outreach in Ohokobe Afara, Umuahia brought seasonal relief to over 60 beneficiaries.',
                'image' => $media['hero'],
                'paragraphs' => [
                    'In December 2022, SIBHN hosted a Christmas humanitarian outreach in Ohokobe Afara, Umuahia, Abia State.',
                    'Over 60 beneficiaries received seasonal support during the outreach, reflecting SIBHN\'s commitment to ensuring vulnerable community members experience care and solidarity during the festive season.',
                ],
            ],
            [
                'slug' => 'ohiya-humanitarian-and-skills-empowerment-2021',
                'title' => 'Laying Grassroots Foundations in Ohiya: Humanitarian and Skills Outreach',
                'category' => 'Humanitarian Assistance',
                'programme_slug' => 'womens-economic-empowerment',
                'published_at' => '2021-09-14',
                'published_label' => '2021 Outreach Archive',
                'location' => 'Ohiya, Umuahia, Abia State',
                'featured' => false,
                'summary' => 'SIBHN\'s 2021 outreach in Ohiya combined immediate humanitarian care with foundational skills empowerment.',
                'image' => $media['community_development'],
                'paragraphs' => [
                    'In 2021, SIBHN carried out a Humanitarian and Skills Empowerment Outreach in Ohiya, establishing a model that integrates direct relief with practical capacity building.',
                    'That dual approach — meeting immediate needs while equipping residents for greater self-reliance — continues to shape SIBHN\'s community programmes across Abia State.',
                ],
            ],
        ];
    }

    /**
     * Find a single story by slug.
     *
     * @return array<string, mixed>|null
     */
    public static function findStory(string $slug): ?array
    {
        foreach (self::stories() as $story) {
            if ($story['slug'] === $slug) {
                return $story;
            }
        }

        return null;
    }

    /**
     * Find related stories for a programme or excluding a specific story.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function relatedStories(?string $programmeSlug = null, ?string $excludeStorySlug = null, int $limit = 3): array
    {
        $all = self::stories();

        $filtered = array_filter($all, static function (array $story) use ($programmeSlug, $excludeStorySlug): bool {
            if ($excludeStorySlug !== null && $story['slug'] === $excludeStorySlug) {
                return false;
            }
            if ($programmeSlug !== null && $story['programme_slug'] !== $programmeSlug) {
                return false;
            }

            return true;
        });

        if (count($filtered) < $limit && $programmeSlug !== null) {
            foreach ($all as $story) {
                if ($story['slug'] === $excludeStorySlug) {
                    continue;
                }
                if (! in_array($story, $filtered, true)) {
                    $filtered[] = $story;
                }
                if (count($filtered) >= $limit) {
                    break;
                }
            }
        }

        return array_slice(array_values($filtered), 0, $limit);
    }
}

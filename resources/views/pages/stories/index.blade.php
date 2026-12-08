@extends('layouts.app')

@section('title', 'Stories and Updates | Social Impact for Better Humanity Network (SIBHN)')
@section('meta_description', 'Read documented outreach reports, field updates, and community interventions from Social Impact for Better Humanity Network (SIBHN).')

@section('content')
    {{-- Publication-Style Masthead on Warm Ivory --}}
    <section class="sibhn-surface-ivory border-b-2 border-forest">
        <div class="editorial-container pb-12 pt-10 sm:pb-14 sm:pt-14">
            <x-breadcrumbs
                tone="dark"
                :items="[
                    ['label' => 'Home', 'url' => route('home')],
                    ['label' => 'Stories & Updates'],
                ]"
            />
            <div class="mt-6 grid items-end gap-8 border-t border-forest/20 pt-8 lg:grid-cols-12">
                <div class="lg:col-span-8">
                    <p class="hero-enter eyebrow text-gold-deep" style="--hero-delay: 0ms;">SIBHN Field Dispatches · Stories &amp; Updates</p>
                    <h1 class="hero-enter heading-display mt-3 text-forest" style="--hero-delay: 60ms;">
                        Field Reports and Documented Community Updates.
                    </h1>
                </div>
                <div class="hero-enter lg:col-span-4 lg:border-l lg:border-rule lg:pl-8" style="--hero-delay: 120ms;">
                    <p class="text-sm leading-relaxed text-muted sm:text-base">
                        Records of SIBHN’s humanitarian outreaches, skills acquisition trainings, school health sessions, and justice-sector engagements across Abia State.
                    </p>
                </div>
            </div>
        </div>
    </section>

    @if ($featuredStory)
        <section class="sibhn-surface-sand border-b border-rule">
            <div class="editorial-container py-12 sm:py-16">
                <x-story-card :story="$featuredStory" :featured="true" :reveal="true" />
            </div>
        </section>
    @endif

    <section class="sibhn-surface-ivory sibhn-dot-surface">
        <div class="editorial-container py-14 sm:py-20">
            <div>
                <x-section-heading
                    eyebrow="Outreach Archive"
                    title="More Stories from Our Work"
                />

                <div class="mt-10 grid gap-x-8 gap-y-12 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($stories as $story)
                        <x-story-card :story="$story" :reveal="true" :delay="($loop->index % 3) * 75" />
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    @if (! empty($storiesVideos))
        <section class="sibhn-surface-sage border-t border-rule-sage">
            <div class="editorial-container py-16 sm:py-20">
                <x-section-heading
                    eyebrow="Video Updates"
                    title="Outreach Highlights on Video"
                />
                <div class="mt-10">
                    <x-video-gallery :videos="$storiesVideos" />
                </div>
            </div>
        </section>
    @endif

    @if (! empty($storiesGalleryFolders))
        <x-field-gallery
            section-id="stories-gallery"
            :folders="$storiesGalleryFolders"
            :per-page="8"
            eyebrow="Community Photo Archive"
            title="Explore Outreach Folders"
            description="Select any outreach folder to inspect individual field photographs and documentary clips."
            tone="ivory"
        />
    @endif

    <x-cta-band
        eyebrow="Stay Connected"
        title="Collaborate on Future Community Outreaches."
        description="Reach out to our Umuahia offices to partner on upcoming humanitarian, health, or educational interventions."
        primary-label="Get Involved"
        :primary-href="route('get-involved')"
        secondary-label="Contact Us"
        :secondary-href="route('contact')"
    />
@endsection

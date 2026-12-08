@extends('layouts.app')

@php
    $totalFolders = count($galleryFolders);
    $totalItems = collect($galleryFolders)->sum('total_count');
    $totalPhotos = collect($galleryFolders)->sum('photo_count');
    $totalVideos = collect($galleryFolders)->sum('video_count');
    $activeMeta = $initialFolder !== 'all'
        ? collect($galleryFolders)->firstWhere('slug', $initialFolder)
        : null;
@endphp

@section('title', $activeMeta ? $activeMeta['name'].' | SIBHN Field Gallery' : 'Field Gallery & Outreach Archive | SIBHN')
@section('meta_description', $activeMeta['description'] ?? 'Explore verified photographs and video documentation across SIBHN community outreaches in Abia State — Imenyi, Amuzuku Girls, Awoja, Ohokobe Afara, and Ohiya.')

@section('content')
    <section class="sibhn-hero-backdrop relative overflow-hidden border-b-4 border-gold text-white">
        <div class="editorial-container relative pb-14 pt-12 sm:pb-20 sm:pt-16">
            <x-breadcrumbs
                tone="light"
                :items="[
                    ['label' => 'Home', 'url' => route('home')],
                    ['label' => 'Our Impact', 'url' => route('impact')],
                    ['label' => $activeMeta ? $activeMeta['name'] : 'Field Gallery'],
                ]"
            />

            <div class="mt-6 grid items-end gap-8 lg:grid-cols-12">
                <div class="lg:col-span-8">
                    <p class="hero-enter eyebrow text-gold" style="--hero-delay: 0ms;">
                        Verified Field Archive
                    </p>
                    <h1 class="hero-enter heading-display mt-3 text-white" style="--hero-delay: 60ms;">
                        {{ $activeMeta ? $activeMeta['name'] : 'Outreach Field Gallery & Media Archive' }}
                    </h1>
                    <p class="hero-enter mt-4 max-w-2xl text-base leading-relaxed text-white/85 sm:text-lg" style="--hero-delay: 120ms;">
                        {{ $activeMeta['description'] ?? 'Browse hundreds of outreach photographs and documentary clips from medical relief camps, menstrual hygiene assemblies, and household distribution drives.' }}
                    </p>
                    <div class="hero-enter mt-7 flex flex-wrap gap-3" style="--hero-delay: 180ms;">
                        <x-button href="#archive-gallery" variant="gold">
                            <span>Browse Photographs &amp; Videos</span>
                            <span aria-hidden="true" class="motion-arrow">&darr;</span>
                        </x-button>
                        <x-button :href="route('impact')" variant="outline-light">
                            View Full Impact Report
                        </x-button>
                    </div>
                </div>

                <div class="lg:col-span-4">
                    <dl class="grid grid-cols-3 divide-x divide-white/15 rounded-md border border-gold/25 bg-black/25 p-5 text-center backdrop-blur-xs">
                        <div class="px-2">
                            <dt class="text-[11px] uppercase tracking-wider text-white/70">Folders</dt>
                            <dd class="font-display mt-1 text-2xl font-bold text-gold sm:text-3xl">{{ $totalFolders }}</dd>
                        </div>
                        <div class="px-2">
                            <dt class="text-[11px] uppercase tracking-wider text-white/70">Photos</dt>
                            <dd class="font-display mt-1 text-2xl font-bold text-white sm:text-3xl">{{ $totalPhotos }}</dd>
                        </div>
                        <div class="px-2">
                            <dt class="text-[11px] uppercase tracking-wider text-white/70">Videos</dt>
                            <dd class="font-display mt-1 text-2xl font-bold text-white sm:text-3xl">{{ $totalVideos }}</dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>
    </section>

    <x-field-gallery
        section-id="archive-gallery"
        :folders="$galleryFolders"
        :initial-folder="$initialFolder"
        :per-page="16"
        :show-header="false"
        :show-archive-link="false"
        tone="ivory"
    />

    <x-cta-band
        eyebrow="Accountability & Transparency"
        title="Partner with us to reach more communities"
        description="Every intervention documented in this gallery relies on community trust, dedicated volunteers, and transparent partnership support."
        primary-label="Get Involved"
        :primary-href="route('get-involved')"
        secondary-label="View Impact Overview"
        :secondary-href="route('impact')"
    />
@endsection

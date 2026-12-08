@props([
    'sdgs' => [],
    'eyebrow' => 'Global Alignment',
    'title' => 'Advancing the UN Sustainable Development Goals locally.',
    'description' => 'SIBHN aligns its grassroots interventions with nine Sustainable Development Goals where community-led action produces measurable human dignity.',
    'layout' => 'split', // 'split' | 'stacked'
])

@php
    $officialColors = [
        1 => '#E5243B',
        2 => '#DDA63A',
        3 => '#4C9F38',
        4 => '#C5192D',
        5 => '#FF3A21',
        8 => '#A21942',
        10 => '#DD1367',
        16 => '#00689D',
        17 => '#19486A',
    ];
    $isSplit = $layout === 'split';
@endphp

<div @class(['grid gap-12 lg:grid-cols-12 lg:gap-14' => $isSplit])>
    <div @class(['lg:col-span-4' => $isSplit, 'max-w-3xl' => ! $isSplit])>
        <x-section-heading
            :eyebrow="$eyebrow"
            :title="$title"
            :description="$description"
        />
        <div data-reveal="up" data-reveal-delay="80" class="mt-6 flex flex-wrap items-center gap-1.5" aria-hidden="true">
            @foreach ($sdgs as $sdg)
                <span
                    class="inline-block h-2.5 w-5 rounded-[1px]"
                    style="background-color: {{ $officialColors[(int) $sdg['number']] ?? '#123B32' }};"
                ></span>
            @endforeach
        </div>
    </div>

    <div @class(['lg:col-span-8' => $isSplit, 'mt-12' => ! $isSplit])>
        <div class="grid gap-x-8 gap-y-8 border-t border-forest/20 pt-8 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($sdgs as $sdg)
                @php
                    $num = (int) $sdg['number'];
                    $color = $officialColors[$num] ?? '#123B32';
                @endphp
                <div
                    data-reveal="up"
                    data-reveal-delay="{{ ($loop->index % 3) * 55 }}"
                    class="group flex flex-col border-b border-rule pb-6"
                >
                    <div class="flex items-center justify-between gap-3">
                        <div class="inline-flex items-center gap-2.5">
                            <span
                                class="inline-flex h-6 min-w-6 items-center justify-center rounded-xs px-1.5 text-[11px] font-bold text-white shadow-2xs"
                                style="background-color: {{ $color }};"
                            >
                                {{ $num }}
                            </span>
                            <span class="text-xs font-bold uppercase tracking-wider text-forest">
                                {{ $sdg['code'] }}
                            </span>
                        </div>
                        <span class="h-px flex-1 bg-rule transition-colors group-hover:bg-gold" aria-hidden="true"></span>
                    </div>
                    <h3 class="font-editorial mt-3 text-base font-semibold leading-snug text-forest">
                        {{ $sdg['title'] }}
                    </h3>
                    <p class="mt-1.5 text-sm leading-relaxed text-muted">
                        {{ $sdg['focus'] }}
                    </p>
                </div>
            @endforeach
        </div>
    </div>
</div>

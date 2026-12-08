@props([
    'media',
    'aspect' => 'aspect-[4/3]',
    'priority' => false,
    'ambient' => false,
    'showCaption' => false,
    'rounded' => 'rounded-md',
])

@php
    $caption = trim((string) ($media['caption'] ?? ''));
    $src = (string) ($media['src'] ?? '');
    $isIllustrative = ! empty($media['is_placeholder']) || str_contains($src, 'images/placeholders/');
    $isInternalPlaceholderNote = $caption !== '' && (
        str_contains($caption, 'Replace with verified')
        || str_starts_with($caption, 'Representative ')
    );
    $displayCaption = $isIllustrative && ($isInternalPlaceholderNote || $caption === '')
        ? 'Illustrative concept visual; field photography pending.'
        : $caption;
@endphp

<figure {{ $attributes->class(['group']) }}>
    <div class="relative {{ $aspect }} {{ $rounded }} overflow-hidden bg-sand">
        <img
            src="{{ asset($media['src']) }}"
            alt="{{ $media['alt'] }}"
            width="{{ $media['width'] ?? 1200 }}"
            height="{{ $media['height'] ?? 900 }}"
            @if ($priority)
                fetchpriority="high"
            @else
                loading="lazy"
            @endif
            decoding="async"
            @class([
                'h-full w-full object-cover object-[center_25%] transition-transform duration-700 ease-out motion-safe:group-hover:scale-[1.03]',
                'hero-image-drift' => $ambient,
            ])
        >
        @if ($isIllustrative)
            <span class="pointer-events-none absolute bottom-2.5 left-2.5 inline-flex items-center gap-1.5 rounded-xs border border-white/20 bg-forest-deep/85 px-2.5 py-1 text-[10px] font-semibold uppercase tracking-wider text-gold-soft backdrop-blur-xs">
                Illustrative Visual
            </span>
        @endif
    </div>
    @if ($showCaption && $displayCaption !== '')
        <figcaption class="mt-2.5 text-xs leading-relaxed text-muted">
            {{ $displayCaption }}
        </figcaption>
    @endif
</figure>

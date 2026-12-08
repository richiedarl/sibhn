@props([
    'eyebrow' => null,
    'title',
    'description' => null,
    'align' => 'left',
    'tone' => 'dark',
    'headingTag' => 'h2',
    'reveal' => true,
])

@php
    $isCenter = $align === 'center';
    $isLight = $tone === 'light';
@endphp

<div
    @if ($reveal) data-reveal="up" @endif
    {{ $attributes->class([
        'max-w-3xl',
        'mx-auto text-center' => $isCenter,
    ]) }}
>
    @if ($eyebrow)
        <p @class([
            'eyebrow inline-flex items-center gap-2',
            'text-gold' => $isLight,
            'text-gold-deep' => ! $isLight,
        ])>
            <span class="h-1.5 w-1.5 rounded-full {{ $isLight ? 'bg-gold' : 'bg-forest' }}" aria-hidden="true"></span>
            <span>{{ $eyebrow }}</span>
        </p>
    @endif

    <{{ $headingTag }} @class([
        'heading-section mt-3',
        'text-white' => $isLight,
        'text-forest' => ! $isLight,
    ])>
        {{ $title }}
    </{{ $headingTag }}>

    @if ($description)
        <p @class([
            'mt-4 text-base leading-relaxed sm:text-lg',
            'text-white/80' => $isLight,
            'text-muted' => ! $isLight,
        ])>
            {{ $description }}
        </p>
    @endif
</div>

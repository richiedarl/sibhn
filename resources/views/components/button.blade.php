@props([
    'href' => null,
    'type' => 'button',
    'variant' => 'forest',
    'size' => 'md',
])

@php
    $base = 'group inline-flex items-center justify-center gap-2 rounded-sm font-semibold tracking-tight transition-[background-color,color,border-color,transform,box-shadow] duration-200 focus-visible:outline-3 focus-visible:outline-offset-3 focus-visible:outline-gold disabled:opacity-60 disabled:cursor-not-allowed motion-safe:hover:-translate-y-0.5 motion-safe:active:translate-y-0';

    $sizes = [
        'sm' => 'min-h-10 px-4 py-2 text-sm',
        'md' => 'min-h-12 px-6 py-3 text-sm sm:text-base',
        'lg' => 'min-h-13 px-7 py-3.5 text-base',
    ];

    $variants = [
        'forest' => 'bg-forest text-white shadow-xs hover:bg-forest-deep hover:shadow-md',
        'teal' => 'bg-teal text-white shadow-xs hover:bg-teal-deep hover:shadow-md',
        'plum' => 'bg-forest text-white shadow-xs hover:bg-teal-dark hover:shadow-md',
        'gold' => 'bg-gold text-teal-deep shadow-xs hover:bg-gold-deep hover:text-white hover:shadow-md',
        'outline' => 'border border-forest/70 text-forest bg-transparent hover:bg-forest hover:text-white hover:border-forest',
        'outline-teal' => 'border border-teal/70 text-teal bg-transparent hover:bg-teal hover:text-white hover:border-teal',
        'outline-plum' => 'border border-forest/70 text-forest bg-transparent hover:bg-forest hover:text-white hover:border-forest',
        'outline-light' => 'border border-white/40 text-white bg-white/[0.06] hover:bg-white hover:text-forest hover:border-white',
        'ghost' => 'rounded-none text-forest hover:text-gold-deep underline decoration-gold decoration-2 underline-offset-4 px-0 motion-safe:hover:translate-y-0',
    ];

    $classes = $base.' '.($sizes[$size] ?? $sizes['md']).' '.($variants[$variant] ?? $variants['forest']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif

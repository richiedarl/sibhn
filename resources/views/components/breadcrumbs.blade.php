@props([
    'items' => [],
    'tone' => 'dark',
])

@php
    $isLight = $tone === 'light';
@endphp

<nav aria-label="Breadcrumb" {{ $attributes }}>
    <ol class="flex flex-wrap items-center gap-2 text-xs sm:text-sm">
        @foreach ($items as $index => $item)
            @if ($index > 0)
                <li aria-hidden="true" @class(['text-white/40' => $isLight, 'text-muted/60' => ! $isLight])>/</li>
            @endif
            <li>
                @if (! empty($item['url']) && ! $loop->last)
                    <a
                        href="{{ $item['url'] }}"
                        @class([
                            'transition-colors hover:underline underline-offset-4',
                            'text-white/85 hover:text-gold' => $isLight,
                            'text-muted hover:text-forest' => ! $isLight,
                        ])
                    >
                        {{ $item['label'] }}
                    </a>
                @else
                    <span
                        aria-current="page"
                        @class([
                            'font-medium',
                            'text-gold-soft' => $isLight,
                            'text-forest' => ! $isLight,
                        ])
                    >
                        {{ $item['label'] }}
                    </span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>

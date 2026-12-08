@props([
    'blocks' => [],
])

<div class="space-y-7 text-base leading-relaxed text-ink sm:text-[1.0625rem]">
    @foreach ($blocks as $block)
        @php
            $type = $block['type'] ?? '';
            $data = $block['data'] ?? [];
        @endphp

        @switch($type)
            @case('paragraph')
                @php
                    $safeHtml = \App\Support\BlogBlockSanitizer::sanitizeInlineHtml($data['html'] ?? '');
                @endphp
                @if ($safeHtml !== '')
                    <p class="leading-relaxed [&_a]:font-semibold [&_a]:text-forest [&_a]:underline [&_a]:decoration-gold [&_a]:underline-offset-4 hover:[&_a]:text-gold-deep [&_code]:rounded-xs [&_code]:bg-sage [&_code]:px-1.5 [&_code]:py-0.5 [&_code]:font-mono [&_code]:text-sm [&_code]:text-forest">
                        {!! $safeHtml !!}
                    </p>
                @endif
                @break

            @case('heading')
                @php
                    $level = in_array((int) ($data['level'] ?? 2), [2, 3, 4], true) ? (int) $data['level'] : 2;
                    $headingClasses = match ($level) {
                        2 => 'font-editorial mt-10 text-2xl font-bold tracking-tight text-forest sm:text-3xl',
                        3 => 'font-editorial mt-8 text-xl font-semibold text-forest sm:text-2xl',
                        default => 'font-editorial mt-6 text-lg font-semibold text-teal',
                    };
                @endphp
                <h{{ $level }} class="{{ $headingClasses }}">
                    {{ $data['text'] ?? '' }}
                </h{{ $level }}>
                @break

            @case('list')
                @php
                    $items = is_array($data['items'] ?? null) ? $data['items'] : [];
                    $tag = ($data['style'] ?? 'unordered') === 'ordered' ? 'ol' : 'ul';
                    $listClass = $tag === 'ol'
                        ? 'list-decimal space-y-2.5 pl-6 marker:font-semibold marker:text-forest'
                        : 'list-disc space-y-2.5 pl-6 marker:text-gold-deep';
                @endphp
                @if (! empty($items))
                    <{{ $tag }} class="{{ $listClass }}">
                        @foreach ($items as $item)
                            <li class="[&_a]:font-semibold [&_a]:text-forest [&_a]:underline [&_a]:decoration-gold">
                                {!! \App\Support\BlogBlockSanitizer::sanitizeInlineHtml($item) !!}
                            </li>
                        @endforeach
                    </{{ $tag }}>
                @endif
                @break

            @case('quote')
                @php
                    $quoteHtml = \App\Support\BlogBlockSanitizer::sanitizeInlineHtml($data['text'] ?? '');
                @endphp
                @if ($quoteHtml !== '')
                    <blockquote class="sibhn-surface-sand my-8 rounded-r-sm border-l-4 border-l-gold px-7 py-6 shadow-xs">
                        <p class="font-editorial text-lg font-medium italic leading-relaxed text-forest sm:text-xl">
                            &ldquo;{!! $quoteHtml !!}&rdquo;
                        </p>
                        @if (! empty($data['citation']))
                            <footer class="mt-3 text-xs font-semibold uppercase tracking-wider text-gold-deep">
                                &mdash; {{ $data['citation'] }}
                            </footer>
                        @endif
                    </blockquote>
                @endif
                @break

            @case('image')
                @php
                    $media = $data['media'] ?? null;
                    $alignment = $data['alignment'] ?? 'wide';
                    $figureClass = match ($alignment) {
                        'full' => 'my-8',
                        'inset' => 'my-8 mx-auto max-w-xl',
                        default => 'my-8',
                    };
                @endphp
                @if ($media)
                    <figure class="{{ $figureClass }}">
                        <div class="overflow-hidden rounded-sm border border-rule bg-sand shadow-xs">
                            <img
                                src="{{ asset($media['src']) }}"
                                alt="{{ ! empty($data['alt']) ? $data['alt'] : ($media['alt'] ?: 'Article illustration') }}"
                                width="{{ $media['width'] ?? 1200 }}"
                                height="{{ $media['height'] ?? 800 }}"
                                loading="lazy"
                                decoding="async"
                                class="w-full object-cover"
                            >
                        </div>
                        @php
                            $imgCaption = trim((string) (! empty($data['caption']) ? $data['caption'] : ($media['caption'] ?? '')));
                            $hideImgCaption = $imgCaption !== '' && (str_contains($imgCaption, 'Replace with verified') || str_starts_with($imgCaption, 'Representative '));
                        @endphp
                        @if ($imgCaption !== '' && ! $hideImgCaption)
                            <figcaption class="mt-2.5 text-xs leading-relaxed text-muted">
                                {{ $imgCaption }}
                            </figcaption>
                        @endif
                    </figure>
                @endif
                @break

            @case('gallery')
                @php
                    $galleryItems = $data['resolved_items'] ?? [];
                    $colsClass = ((int) ($data['columns'] ?? 2) === 3) ? 'sm:grid-cols-3' : 'sm:grid-cols-2';
                @endphp
                @if (! empty($galleryItems))
                    <figure class="my-8">
                        <div class="grid gap-4 {{ $colsClass }}">
                            @foreach ($galleryItems as $gItem)
                                <div class="overflow-hidden rounded-md border border-rule bg-white shadow-xs">
                                    <img
                                        src="{{ asset($gItem['src']) }}"
                                        alt="{{ $gItem['alt'] ?: 'Gallery image' }}"
                                        width="{{ $gItem['width'] ?? 800 }}"
                                        height="{{ $gItem['height'] ?? 600 }}"
                                        loading="lazy"
                                        decoding="async"
                                        class="aspect-[4/3] w-full object-cover transition-transform duration-500 hover:scale-[1.03]"
                                    >
                                    @if (! empty($gItem['caption']))
                                        <p class="bg-white px-3 py-2 text-xs text-muted">{{ $gItem['caption'] }}</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                        @if (! empty($data['caption']))
                            <figcaption class="mt-2.5 text-xs leading-relaxed text-muted">
                                {{ $data['caption'] }}
                            </figcaption>
                        @endif
                    </figure>
                @endif
                @break

            @case('video')
                @if (! empty($data['video_payload']))
                    <div class="my-8">
                        <x-video-player :video="$data['video_payload']" />
                    </div>
                @endif
                @break

            @case('cta')
                @if (! empty($data['label']) && ! empty($data['url']) && \App\Support\BlogBlockSanitizer::isSafeUrl($data['url']))
                    @php
                        $ctaStyle = match ($data['style'] ?? 'forest') {
                            'gold' => 'bg-gold text-forest-deep hover:bg-gold-deep hover:text-white',
                            'teal' => 'bg-teal text-white hover:bg-teal-deep',
                            'plum' => 'bg-plum text-white hover:bg-plum-deep',
                            'outline' => 'border border-forest text-forest hover:bg-forest hover:text-white',
                            default => 'bg-forest text-white hover:bg-forest-deep',
                        };
                        $newTab = ! empty($data['open_in_new_tab']);
                    @endphp
                    <div class="my-6">
                        <a
                            href="{{ $data['url'] }}"
                            @if ($newTab) target="_blank" rel="noopener noreferrer" @endif
                            class="inline-flex min-h-11 items-center gap-2 rounded-sm px-6 py-3 text-sm font-semibold transition-colors {{ $ctaStyle }}"
                        >
                            <span>{{ $data['label'] }}</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                    </div>
                @endif
                @break

            @case('separator')
                @if (($data['style'] ?? 'rule') === 'gold')
                    <div class="sibhn-accent-rule my-10 h-[2px] w-full rounded-full opacity-80" role="separator"></div>
                @else
                    <hr class="my-10 border-0 border-t border-rule">
                @endif
                @break

            @case('table')
                @php
                    $rows = is_array($data['rows'] ?? null) ? $data['rows'] : [];
                    $hasHeader = ! empty($data['has_header']) && count($rows) > 1;
                @endphp
                @if (! empty($rows))
                    <div class="sibhn-card my-8 overflow-x-auto">
                        <table class="w-full border-collapse text-left text-sm">
                            @if (! empty($data['caption']))
                                <caption class="border-b border-rule bg-sage px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-forest">
                                    {{ $data['caption'] }}
                                </caption>
                            @endif
                            @if ($hasHeader)
                                <thead class="border-b border-rule bg-sage text-xs uppercase tracking-wider text-forest">
                                    <tr>
                                        @foreach ($rows[0] as $cell)
                                            <th scope="col" class="border-r border-rule px-4 py-3 font-semibold last:border-r-0">
                                                {!! \App\Support\BlogBlockSanitizer::sanitizeInlineHtml($cell) !!}
                                            </th>
                                        @endforeach
                                    </tr>
                                </thead>
                            @endif
                            <tbody class="divide-y divide-rule">
                                @foreach ($hasHeader ? array_slice($rows, 1) : $rows as $row)
                                    <tr>
                                        @foreach ($row as $cell)
                                            <td class="border-r border-rule px-4 py-3 last:border-r-0">
                                                {!! \App\Support\BlogBlockSanitizer::sanitizeInlineHtml($cell) !!}
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
                @break

            @case('code')
                @if (! empty($data['code']))
                    <pre class="my-6 overflow-x-auto rounded-sm border border-forest/30 bg-teal-deep p-5 font-mono text-xs leading-relaxed text-ivory"><code class="language-{{ $data['language'] ?? 'text' }}">{{ $data['code'] }}</code></pre>
                @endif
                @break
        @endswitch
    @endforeach
</div>

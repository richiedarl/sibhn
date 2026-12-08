@props([
    'mediaItems',
    'selectedId' => null,
    'fieldName' => 'media_id',
    'label' => 'Featured Image',
    'allowUpload' => true,
])

@php
    $selectedMedia = $selectedId ? $mediaItems->firstWhere('id', (int) $selectedId) : null;
@endphp

<div
    x-data="{
        selectedId: '{{ old($fieldName, $selectedId ?? '') }}',
        selectedUrl: '{{ $selectedMedia ? $selectedMedia->url() : '' }}',
        selectedTitle: '{{ $selectedMedia ? e($selectedMedia->title) : 'None selected' }}',
        pickerOpen: false,
        choose(id, url, title) {
            this.selectedId = String(id);
            this.selectedUrl = url;
            this.selectedTitle = title;
            this.pickerOpen = false;
        },
        clear() {
            this.selectedId = '';
            this.selectedUrl = '';
            this.selectedTitle = 'None selected';
        }
    }"
    class="space-y-4 border border-rule bg-ivory/40 p-5"
>
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <label for="{{ $fieldName }}_select" class="block text-sm font-semibold text-forest">
                {{ $label }}
            </label>
            <p class="mt-0.5 text-xs text-muted">
                Choose an existing image from the Media Library{{ $allowUpload ? ' or upload a new photograph below' : '' }}.
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button
                type="button"
                @click="pickerOpen = !pickerOpen"
                class="border border-forest bg-white px-3 py-1.5 text-xs font-semibold text-forest hover:bg-forest hover:text-white"
            >
                <span x-text="pickerOpen ? 'Hide Library Grid' : 'Browse Media Library'">Browse Media Library</span>
            </button>
            <button
                type="button"
                x-show="selectedId !== ''"
                @click="clear()"
                class="border border-rule bg-white px-3 py-1.5 text-xs font-medium text-muted hover:text-ink"
            >
                Clear
            </button>
        </div>
    </div>

    {{-- Accessible select fallback so forms also work cleanly without JS --}}
    <select
        id="{{ $fieldName }}_select"
        name="{{ $fieldName }}"
        x-model="selectedId"
        @change="
            const opt = $event.target.selectedOptions[0];
            selectedUrl = opt?.dataset.url || '';
            selectedTitle = opt?.dataset.title || 'None selected';
        "
        class="min-h-11 w-full border border-rule bg-white px-3 py-2 text-sm text-ink focus:border-forest"
    >
        <option value="" data-url="" data-title="None selected">-- No image selected --</option>
        @foreach ($mediaItems as $item)
            <option
                value="{{ $item->id }}"
                data-url="{{ $item->url() }}"
                data-title="{{ $item->title }}"
                @selected((string) old($fieldName, $selectedId ?? '') === (string) $item->id)
            >
                {{ $item->title }} {{ $item->is_placeholder ? '(Placeholder visual)' : '' }}
            </option>
        @endforeach
    </select>

    {{-- Selected preview --}}
    <div x-show="selectedUrl !== ''" x-cloak class="flex items-center gap-4 border border-rule bg-white p-3">
        <img :src="selectedUrl" :alt="selectedTitle" class="h-16 w-24 shrink-0 object-cover bg-sage">
        <div class="text-xs">
            <p class="font-semibold text-forest" x-text="selectedTitle"></p>
            <p class="mt-0.5 text-muted">Selected from Media Library</p>
        </div>
    </div>

    {{-- Expandable visual Media Library picker --}}
    <div x-show="pickerOpen" x-cloak class="grid max-h-72 grid-cols-2 gap-3 overflow-y-auto border border-rule bg-white p-3 sm:grid-cols-3 md:grid-cols-4">
        @foreach ($mediaItems as $item)
            <button
                type="button"
                @click="choose({{ $item->id }}, '{{ $item->url() }}', '{{ e($item->title) }}')"
                :class="selectedId === '{{ $item->id }}' ? 'border-forest ring-2 ring-gold' : 'border-rule hover:border-forest/50'"
                class="flex flex-col border bg-ivory/30 p-1.5 text-left transition-colors"
            >
                <img src="{{ $item->url() }}" alt="{{ $item->alt_text }}" class="aspect-[4/3] w-full object-cover">
                <span class="mt-1.5 line-clamp-1 text-[11px] font-semibold text-forest">{{ $item->title }}</span>
                @if ($item->is_placeholder)
                    <span class="text-[10px] text-gold-deep">Placeholder visual</span>
                @endif
            </button>
        @endforeach
    </div>

    @if ($allowUpload)
        <div class="grid gap-3 border-t border-rule pt-4 sm:grid-cols-2">
            <div>
                <label for="image_upload" class="block text-xs font-semibold text-forest">
                    Or upload new image (JPG, PNG, WebP · max 4 MB)
                </label>
                <input
                    type="file"
                    id="image_upload"
                    name="image_upload"
                    accept="image/jpeg,image/png,image/webp"
                    class="mt-1.5 block w-full text-xs text-muted file:mr-3 file:border-0 file:bg-forest file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white hover:file:bg-forest-deep"
                >
            </div>
            <div>
                <label for="image_alt_text" class="block text-xs font-semibold text-forest">
                    New image alt text (if uploading)
                </label>
                <input
                    type="text"
                    id="image_alt_text"
                    name="image_alt_text"
                    value="{{ old('image_alt_text') }}"
                    placeholder="Describe the photograph clearly"
                    class="mt-1.5 min-h-10 w-full border border-rule bg-white px-3 py-1.5 text-sm text-ink focus:border-forest"
                >
            </div>
        </div>
    @endif
</div>

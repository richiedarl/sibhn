@php
    $initialBlocks = old('blocks_json')
        ? (json_decode((string) old('blocks_json'), true) ?: [])
        : (is_array($post->blocks) ? $post->blocks : []);

    $mediaPayload = $mediaItems->map(fn ($m) => [
        'id' => $m->id,
        'title' => $m->title,
        'url' => $m->url(),
        'alt' => $m->alt_text,
        'caption' => $m->caption,
    ])->values()->all();

    $videoPayload = $publishedVideos->map(fn ($v) => [
        'id' => $v->id,
        'title' => $v->title,
        'provider_label' => $v->providerLabel(),
        'status' => $v->status,
    ])->values()->all();
@endphp

<div
    x-data="blogBlockEditor({
        initialBlocks: @js($initialBlocks),
        mediaLibrary: @js($mediaPayload),
        videoLibrary: @js($videoPayload),
        mediaUploadUrl: @js(route('admin.blog.posts.media-upload')),
        csrfToken: @js(csrf_token()),
    })"
    class="space-y-4 border border-rule bg-ivory/35 p-5"
>
    <input type="hidden" name="blocks_json" :value="serializedBlocks">

    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-rule pb-3">
        <div>
            <h2 class="text-sm font-bold uppercase tracking-wider text-forest">Visual Block Editor</h2>
            <p class="text-xs text-muted">
                Build structured article content using blocks. Estimated reading time:
                <strong class="text-forest" x-text="estimatedMinutes + ' min'"></strong>.
            </p>
        </div>

        <div class="flex flex-wrap gap-1.5">
            <template x-for="bt in blockTypes" :key="bt.type">
                <button
                    type="button"
                    @click="addBlock(bt.type)"
                    class="border border-rule bg-white px-2.5 py-1 text-xs font-semibold text-forest transition-colors hover:border-forest hover:bg-forest hover:text-white"
                    x-text="'+ ' + bt.label"
                ></button>
            </template>
        </div>
    </div>

    {{-- Blocks Stack --}}
    <div class="space-y-4">
        <template x-for="(block, index) in blocks" :key="block.id">
            <div class="border border-rule bg-white shadow-xs">
                {{-- Block Header Toolbar --}}
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-rule bg-sage px-4 py-2 text-xs">
                    <div class="flex items-center gap-2">
                        <span class="bg-forest px-2 py-0.5 text-[11px] font-bold uppercase tracking-wider text-gold" x-text="blockLabel(block.type)"></span>
                        <span class="text-muted" x-text="'Block #' + (index + 1)"></span>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5">
                        <button type="button" @click="moveBlock(index, -1)" :disabled="index === 0" class="border border-rule bg-white px-2 py-1 font-semibold text-ink hover:border-forest disabled:opacity-40" title="Move Up">&uarr;</button>
                        <button type="button" @click="moveBlock(index, 1)" :disabled="index === blocks.length - 1" class="border border-rule bg-white px-2 py-1 font-semibold text-ink hover:border-forest disabled:opacity-40" title="Move Down">&darr;</button>
                        <button type="button" @click="duplicateBlock(index)" class="border border-rule bg-white px-2 py-1 font-semibold text-ink hover:border-forest">Duplicate</button>
                        <button type="button" @click="removeBlock(index)" class="border border-[#b42318]/40 bg-white px-2 py-1 font-semibold text-[#b42318] hover:bg-[#b42318] hover:text-white">Remove</button>
                    </div>
                </div>

                <div class="p-4 space-y-3">
                    {{-- PARAGRAPH --}}
                    <template x-if="block.type === 'paragraph'">
                        <div class="space-y-2">
                            <div class="flex flex-wrap gap-1.5">
                                <button type="button" @click="wrapSelection('para-' + block.id, '<strong>', '</strong>')" class="border border-rule px-2 py-0.5 text-xs font-bold hover:border-forest">B</button>
                                <button type="button" @click="wrapSelection('para-' + block.id, '<em>', '</em>')" class="border border-rule px-2 py-0.5 text-xs italic hover:border-forest">I</button>
                                <button type="button" @click="wrapSelection('para-' + block.id, '<u>', '</u>')" class="border border-rule px-2 py-0.5 text-xs underline hover:border-forest">U</button>
                                <button type="button" @click="insertInlineLink('para-' + block.id)" class="border border-rule px-2 py-0.5 text-xs font-semibold text-forest hover:border-forest">Link</button>
                                <button type="button" @click="wrapSelection('para-' + block.id, '<code>', '</code>')" class="border border-rule px-2 py-0.5 font-mono text-xs hover:border-forest">&lt;/&gt;</button>
                            </div>
                            <textarea
                                :id="'para-' + block.id"
                                x-model="block.data.html"
                                rows="4"
                                placeholder="Write paragraph text. Highlight text and use B / I / U / Link buttons for inline formatting."
                                class="w-full border border-rule px-3 py-2 text-sm leading-relaxed"
                            ></textarea>
                        </div>
                    </template>

                    {{-- HEADING --}}
                    <template x-if="block.type === 'heading'">
                        <div class="grid gap-3 sm:grid-cols-12">
                            <div class="sm:col-span-3">
                                <label class="block text-xs font-semibold text-muted">Level</label>
                                <select x-model.number="block.data.level" class="mt-1 min-h-10 w-full border border-rule bg-white px-2.5 py-1.5 text-sm font-semibold">
                                    <option value="2">H2 — Section</option>
                                    <option value="3">H3 — Subsection</option>
                                    <option value="4">H4 — Minor Heading</option>
                                </select>
                            </div>
                            <div class="sm:col-span-9">
                                <label class="block text-xs font-semibold text-muted">Heading Text</label>
                                <input type="text" x-model="block.data.text" placeholder="Enter heading..." class="mt-1 min-h-10 w-full border border-rule px-3 py-1.5 text-sm font-semibold">
                            </div>
                        </div>
                    </template>

                    {{-- LIST --}}
                    <template x-if="block.type === 'list'">
                        <div class="space-y-2.5">
                            <div class="flex flex-wrap items-center gap-3">
                                <select x-model="block.data.style" class="min-h-9 border border-rule bg-white px-2.5 py-1 text-xs font-semibold text-forest">
                                    <option value="unordered">Bulleted List (UL)</option>
                                    <option value="ordered">Numbered List (OL)</option>
                                </select>
                                <button type="button" @click="addListItem(block)" class="border border-forest px-2.5 py-1 text-xs font-semibold text-forest hover:bg-forest hover:text-white">+ Add List Item</button>
                            </div>
                            <div class="space-y-2">
                                <template x-for="(item, itemIdx) in block.data.items" :key="itemIdx">
                                    <div class="flex items-center gap-2">
                                        <span class="w-6 text-center text-xs font-semibold text-muted" x-text="block.data.style === 'ordered' ? (itemIdx + 1) + '.' : '•'"></span>
                                        <input type="text" x-model="block.data.items[itemIdx]" placeholder="List item text (supports <strong>, <em>, <a>)..." class="min-h-9 flex-1 border border-rule px-3 py-1 text-sm">
                                        <button type="button" @click="removeListItem(block, itemIdx)" class="border border-rule px-2 py-1 text-xs text-[#b42318] hover:border-[#b42318]">&times;</button>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>

                    {{-- BLOCKQUOTE --}}
                    <template x-if="block.type === 'quote'">
                        <div class="space-y-3">
                            <div class="flex flex-wrap gap-1.5">
                                <button type="button" @click="wrapSelection('quote-' + block.id, '<strong>', '</strong>')" class="border border-rule px-2 py-0.5 text-xs font-bold hover:border-forest">B</button>
                                <button type="button" @click="wrapSelection('quote-' + block.id, '<em>', '</em>')" class="border border-rule px-2 py-0.5 text-xs italic hover:border-forest">I</button>
                                <button type="button" @click="insertInlineLink('quote-' + block.id)" class="border border-rule px-2 py-0.5 text-xs font-semibold text-forest hover:border-forest">Link</button>
                            </div>
                            <textarea :id="'quote-' + block.id" x-model="block.data.text" rows="2" placeholder="Enter highlighted quote or beneficiary statement..." class="w-full border border-rule px-3 py-2 text-sm italic"></textarea>
                            <input type="text" x-model="block.data.citation" placeholder="Attribution / Citation (optional)" class="min-h-10 w-full border border-rule px-3 py-1.5 text-xs">
                        </div>
                    </template>

                    {{-- IMAGE --}}
                    <template x-if="block.type === 'image'">
                        <div class="space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <template x-if="findMedia(block.data.media_id)">
                                        <img :src="findMedia(block.data.media_id).url" :alt="block.data.alt || ''" class="h-16 w-24 border border-rule object-cover">
                                    </template>
                                    <div class="text-xs">
                                        <p class="font-semibold text-forest" x-text="findMedia(block.data.media_id) ? findMedia(block.data.media_id).title : 'No image selected'"></p>
                                        <p class="text-muted">Uses SIBHN Media Library</p>
                                    </div>
                                </div>
                                <button type="button" @click="openMediaModal(index, 'image')" class="bg-forest px-3 py-1.5 text-xs font-semibold text-white hover:bg-forest-deep">
                                    Select / Upload Image
                                </button>
                            </div>
                            <div class="grid gap-3 sm:grid-cols-3">
                                <input type="text" x-model="block.data.alt" placeholder="Descriptive alternative text *" class="min-h-10 border border-rule px-3 py-1.5 text-xs">
                                <input type="text" x-model="block.data.caption" placeholder="Optional caption" class="min-h-10 border border-rule px-3 py-1.5 text-xs">
                                <select x-model="block.data.alignment" class="min-h-10 border border-rule bg-white px-2.5 py-1.5 text-xs font-medium">
                                    <option value="wide">Standard Editorial Width</option>
                                    <option value="full">Full Container Width</option>
                                    <option value="inset">Compact Inset Frame</option>
                                </select>
                            </div>
                        </div>
                    </template>

                    {{-- GALLERY --}}
                    <template x-if="block.type === 'gallery'">
                        <div class="space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <select x-model.number="block.data.columns" class="min-h-9 border border-rule bg-white px-2.5 py-1 text-xs font-semibold">
                                        <option value="2">2 Columns</option>
                                        <option value="3">3 Columns</option>
                                    </select>
                                    <span class="text-xs text-muted" x-text="(block.data.items || []).length + ' image(s)'"></span>
                                </div>
                                <button type="button" @click="openMediaModal(index, 'gallery')" class="bg-forest px-3 py-1.5 text-xs font-semibold text-white hover:bg-forest-deep">
                                    + Add Gallery Image
                                </button>
                            </div>
                            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                <template x-for="(gItem, gIdx) in (block.data.items || [])" :key="gIdx">
                                    <div class="border border-rule bg-ivory/40 p-2.5 text-xs space-y-2">
                                        <template x-if="findMedia(gItem.media_id)">
                                            <img :src="findMedia(gItem.media_id).url" :alt="gItem.alt || ''" class="h-24 w-full object-cover">
                                        </template>
                                        <input type="text" x-model="gItem.alt" placeholder="Alt text" class="w-full border border-rule bg-white px-2 py-1 text-xs">
                                        <input type="text" x-model="gItem.caption" placeholder="Caption" class="w-full border border-rule bg-white px-2 py-1 text-xs">
                                        <button type="button" @click="removeGalleryItem(block, gIdx)" class="text-[11px] font-semibold text-[#b42318] hover:underline">Remove from gallery</button>
                                    </div>
                                </template>
                            </div>
                            <input type="text" x-model="block.data.caption" placeholder="Overall gallery caption (optional)" class="min-h-10 w-full border border-rule px-3 py-1.5 text-xs">
                        </div>
                    </template>

                    {{-- VIDEO --}}
                    <template x-if="block.type === 'video'">
                        <div class="space-y-3">
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="block text-xs font-semibold text-muted">Choose Existing SIBHN Video</label>
                                    <select x-model="block.data.video_id" class="mt-1 min-h-10 w-full border border-rule bg-white px-2.5 py-1.5 text-xs">
                                        <option value="">-- Select from Video Library --</option>
                                        <template x-for="vid in videoLibrary" :key="vid.id">
                                            <option :value="vid.id" x-text="vid.title + ' (' + vid.provider_label + (vid.status !== 'published' ? ' — Draft' : '') + ')'"></option>
                                        </template>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-muted">Or Direct YouTube / Google Drive URL</label>
                                    <input type="url" x-model="block.data.video_url" placeholder="https://www.youtube.com/watch?v=... or https://drive.google.com/file/d/..." class="mt-1 min-h-10 w-full border border-rule px-3 py-1.5 text-xs">
                                </div>
                            </div>
                            <input type="text" x-model="block.data.caption" placeholder="Optional video title / caption override" class="min-h-10 w-full border border-rule px-3 py-1.5 text-xs">
                        </div>
                    </template>

                    {{-- CTA BUTTON --}}
                    <template x-if="block.type === 'cta'">
                        <div class="grid gap-3 sm:grid-cols-12">
                            <div class="sm:col-span-4">
                                <input type="text" x-model="block.data.label" placeholder="Button Label (e.g. Support This Outreach)" class="min-h-10 w-full border border-rule px-3 py-1.5 text-xs font-semibold">
                            </div>
                            <div class="sm:col-span-5">
                                <input type="text" x-model="block.data.url" placeholder="Target URL (/get-involved or https://...)" class="min-h-10 w-full border border-rule px-3 py-1.5 text-xs">
                            </div>
                            <div class="sm:col-span-3 flex items-center gap-2">
                                <select x-model="block.data.style" class="min-h-10 flex-1 border border-rule bg-white px-2 py-1 text-xs">
                                    <option value="forest">Forest Green (Default)</option>
                                    <option value="teal">Deep Teal</option>
                                    <option value="gold">Warm Gold</option>
                                    <option value="outline">Outline</option>
                                    <option value="plum">Plum Accent (Legacy)</option>
                                </select>
                                <label class="inline-flex items-center gap-1 text-xs whitespace-nowrap">
                                    <input type="checkbox" x-model="block.data.open_in_new_tab" class="accent-forest">
                                    <span>New tab</span>
                                </label>
                            </div>
                        </div>
                    </template>

                    {{-- SEPARATOR --}}
                    <template x-if="block.type === 'separator'">
                        <div class="flex items-center justify-between gap-4 py-2">
                            <div class="h-px flex-1" :class="block.data.style === 'gold' ? 'bg-gold' : 'bg-rule'"></div>
                            <select x-model="block.data.style" class="border border-rule bg-white px-2 py-1 text-xs">
                                <option value="rule">Subtle Rule Divider</option>
                                <option value="gold">Gold Accent Divider</option>
                            </select>
                        </div>
                    </template>

                    {{-- TABLE --}}
                    <template x-if="block.type === 'table'">
                        <div class="space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <button type="button" @click="addTableRow(block)" class="border border-forest px-2.5 py-1 text-xs font-semibold text-forest">+ Row</button>
                                    <button type="button" @click="addTableColumn(block)" class="border border-forest px-2.5 py-1 text-xs font-semibold text-forest">+ Column</button>
                                </div>
                                <label class="inline-flex items-center gap-1.5 text-xs font-medium text-forest">
                                    <input type="checkbox" x-model="block.data.has_header" class="accent-forest">
                                    <span>Treat first row as header</span>
                                </label>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full border-collapse border border-rule text-xs">
                                    <tbody>
                                        <template x-for="(row, rIdx) in block.data.rows" :key="rIdx">
                                            <tr :class="block.data.has_header && rIdx === 0 ? 'bg-sage font-semibold' : 'bg-white'">
                                                <template x-for="(cell, cIdx) in row" :key="cIdx">
                                                    <td class="border border-rule p-1.5">
                                                        <input type="text" x-model="block.data.rows[rIdx][cIdx]" class="w-full border-0 bg-transparent px-1 py-0.5 text-xs focus:outline-none">
                                                    </td>
                                                </template>
                                                <td class="w-16 border border-rule p-1 text-center">
                                                    <button type="button" @click="removeTableRow(block, rIdx)" class="text-[#b42318] hover:underline">Del row</button>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                            <input type="text" x-model="block.data.caption" placeholder="Optional table caption" class="min-h-9 w-full border border-rule px-3 py-1 text-xs">
                        </div>
                    </template>

                    {{-- CODE --}}
                    <template x-if="block.type === 'code'">
                        <div class="space-y-2">
                            <input type="text" x-model="block.data.language" placeholder="Language (e.g. text, json, php, html)" class="min-h-9 w-48 border border-rule px-2.5 py-1 text-xs font-mono">
                            <textarea x-model="block.data.code" rows="4" placeholder="Paste formatted code or structured text..." class="w-full border border-rule bg-forest-deep p-3 font-mono text-xs text-white"></textarea>
                        </div>
                    </template>

                    {{-- Quick insert after block --}}
                    <div class="flex items-center justify-end gap-1.5 border-t border-rule/60 pt-2 text-[11px] text-muted">
                        <span>Insert below:</span>
                        <button type="button" @click="addBlock('paragraph', index)" class="underline hover:text-forest">Paragraph</button>
                        <button type="button" @click="addBlock('heading', index)" class="underline hover:text-forest">Heading</button>
                        <button type="button" @click="addBlock('image', index)" class="underline hover:text-forest">Image</button>
                        <button type="button" @click="addBlock('video', index)" class="underline hover:text-forest">Video</button>
                    </div>
                </div>
            </div>
        </template>
    </div>

    {{-- Integrated Media Library Modal for Block Insertion & Inline Upload --}}
    <div
        x-show="mediaModalOpen"
        x-cloak
        @keydown.escape.window="closeMediaModal()"
        class="fixed inset-0 z-50 flex items-center justify-center bg-forest-deep/75 p-4"
        role="dialog"
        aria-modal="true"
        aria-label="Insert Media into Article Block"
    >
        <div class="max-h-[90vh] w-full max-w-3xl overflow-y-auto border border-forest/20 bg-white p-6 shadow-xl">
            <div class="flex items-center justify-between border-b border-rule pb-3">
                <h3 class="text-base font-bold text-forest">Select or Upload Article Media</h3>
                <button type="button" @click="closeMediaModal()" class="border border-rule px-2.5 py-1 text-xs font-semibold text-ink hover:border-forest">Close</button>
            </div>

            <div class="mt-4 space-y-3 border border-rule bg-ivory/40 p-4">
                <p class="text-xs font-bold uppercase tracking-wider text-forest">Upload New Image to SIBHN Library</p>
                <div class="grid gap-3 sm:grid-cols-2">
                    <input type="text" x-model="newMediaAlt" placeholder="Descriptive alternative text" class="min-h-9 border border-rule bg-white px-3 py-1 text-xs">
                    <input type="text" x-model="newMediaCaption" placeholder="Caption (optional)" class="min-h-9 border border-rule bg-white px-3 py-1 text-xs">
                </div>
                <input type="file" accept="image/jpeg,image/png,image/webp" @change="uploadNewBlockMedia($event)" :disabled="uploadingMedia" class="block w-full text-xs text-muted file:mr-3 file:border-0 file:bg-forest file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white">
                <p x-show="uploadingMedia" class="text-xs font-semibold text-forest">Uploading image safely...</p>
                <p x-show="uploadError" x-text="uploadError" class="text-xs font-semibold text-[#b42318]"></p>
            </div>

            <div class="mt-5 grid max-h-80 grid-cols-2 gap-3 overflow-y-auto sm:grid-cols-3 md:grid-cols-4">
                <template x-for="item in mediaLibrary" :key="item.id">
                    <button
                        type="button"
                        @click="selectMediaForTarget(item)"
                        class="flex flex-col border border-rule bg-white text-left transition-colors hover:border-forest"
                    >
                        <img :src="item.url" :alt="item.alt || item.title" class="h-24 w-full object-cover bg-sage">
                        <span class="truncate p-2 text-[11px] font-medium text-forest" x-text="item.title"></span>
                    </button>
                </template>
            </div>
        </div>
    </div>
</div>

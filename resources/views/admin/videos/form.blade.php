@extends('layouts.admin')

@section('title', $isEdit ? 'Edit Video' : 'Add Video')
@section('page_title', $isEdit ? 'Edit & Preview Video' : 'Add Video')

@section('content')
    @php
        $initialUrl = old('video_url', $video->isUploaded() ? '' : $video->resolvedSourceUrl());
        $initialProvider = $video->exists ? $video->resolvedProvider() : 'youtube';
        $oldSourceType = old('source_type');
        $initialMode = match (true) {
            $oldSourceType === 'upload' => 'upload',
            $oldSourceType === 'external' && str_contains(strtolower((string) $initialUrl), 'drive.google.com') => 'google_drive',
            $oldSourceType === 'external' => 'youtube',
            $initialProvider === 'upload' => 'upload',
            $initialProvider === 'google_drive' => 'google_drive',
            default => 'youtube',
        };

        $parsedPreview = (!$video->isUploaded() && filled($initialUrl))
            ? \App\Support\VideoPlatform::parse($initialUrl)
            : null;
        $uploadedPreviewUrl = $video->uploadedVideoUrl();
        $thumb = $video->thumbnailPayload();
        $posterUrl = $thumb
            ? (str_starts_with($thumb['src'], 'http') ? $thumb['src'] : asset($thumb['src']))
            : null;
    @endphp

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.videos.index') }}" class="text-sm font-semibold text-forest hover:underline">&larr; Back to Videos</a>
        @if ($isEdit && $video->watchUrl())
            <a href="{{ $video->watchUrl() }}" target="_blank" rel="noopener noreferrer" class="text-sm font-semibold text-gold-deep hover:underline">
                {{ $video->isUploaded() ? 'Open Uploaded File' : 'Open Original on '.$video->providerLabel() }} &rarr;
            </a>
        @endif
    </div>

    {{-- Live Pre-Publish Preview & Playback Verification --}}
    @if ($video->isUploaded() && $uploadedPreviewUrl)
        <section class="mb-6 border border-rule bg-white p-6">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-rule pb-3">
                <div>
                    <p class="eyebrow text-gold-deep">Pre-Publish Preview · Uploaded Video</p>
                    <h2 class="text-base font-bold text-forest">{{ old('title', $video->title ?: 'Uploaded Video Preview') }}</h2>
                </div>
                <span class="bg-gold-soft px-2.5 py-1 text-xs font-semibold text-forest">
                    {{ $video->uploaded_mime_type }} @if ($video->formattedFileSize()) · {{ $video->formattedFileSize() }} @endif
                </span>
            </div>
            <div class="mt-4 max-w-3xl">
                <div class="aspect-video overflow-hidden rounded-sm border border-rule bg-forest-deep">
                    <video
                        controls
                        playsinline
                        width="1280"
                        height="720"
                        preload="metadata"
                        @if ($posterUrl) poster="{{ $posterUrl }}" @endif
                        class="h-full w-full bg-forest-deep object-contain"
                    >
                        <source src="{{ $uploadedPreviewUrl }}" type="{{ $video->uploaded_mime_type ?: 'video/mp4' }}">
                        Your browser does not support inline video playback.
                        <a href="{{ $uploadedPreviewUrl }}" class="underline text-gold">Download the video file</a>.
                    </video>
                </div>
                <p class="mt-2 text-xs text-muted">
                    Stored file: <strong>{{ $video->uploaded_original_filename }}</strong>. Play the preview above to confirm video and audio before switching Status to Published.
                </p>
            </div>
        </section>
    @elseif ($parsedPreview)
        <section class="mb-6 border border-rule bg-white p-6">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-rule pb-3">
                <div>
                    <p class="eyebrow text-gold-deep">Pre-Publish Preview · {{ \App\Support\VideoPlatform::providerLabel($parsedPreview['provider']) }}</p>
                    <h2 class="text-base font-bold text-forest">{{ old('title', $video->title ?: 'Video Player Preview') }}</h2>
                </div>
                <span class="bg-sage px-2.5 py-1 text-xs font-medium text-muted">
                    Video ID: {{ $parsedPreview['id'] }}
                </span>
            </div>
            <div class="mt-4 max-w-3xl">
                <div class="aspect-video overflow-hidden rounded-sm border border-rule bg-forest-deep">
                    <iframe
                        src="{{ \App\Support\VideoPlatform::embedUrl($parsedPreview['provider'], $parsedPreview['id']) }}"
                        title="Preview of {{ old('title', $video->title ?: 'Video') }}"
                        class="h-full w-full border-0"
                        loading="lazy"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; fullscreen"
                        allowfullscreen
                        referrerpolicy="strict-origin-when-cross-origin"
                        sandbox="allow-scripts allow-same-origin allow-popups allow-forms allow-presentation"
                    ></iframe>
                </div>
                <div class="mt-3 border-l-4 border-gold bg-ivory/60 p-3 text-xs leading-relaxed text-ink">
                    @if ($parsedPreview['provider'] === \App\Models\Video::PROVIDER_GOOGLE_DRIVE)
                        <strong>Playback check required before publishing:</strong> Press Play above. A valid Drive URL format does not confirm public access—if Google Drive prompts you to request access or sign in, open the file in Drive, set <em>General Access</em> to <strong>Anyone with the link &rarr; Viewer</strong>, and refresh this page.
                    @else
                        <strong>Playback check required before publishing:</strong> Press Play above to confirm the video loads cleanly and has <strong>Allow embedding</strong> enabled in YouTube Studio.
                    @endif
                </div>
            </div>
        </section>
    @endif

    <form
        id="sibhn-video-form"
        action="{{ $isEdit ? route('admin.videos.update', $video) : route('admin.videos.store') }}"
        method="POST"
        enctype="multipart/form-data"
        class="space-y-7 border border-rule bg-white p-6 sm:p-8"
        x-data="{
            sourceMode: @js($initialMode),
            url: @js($initialUrl),
            maxUploadBytes: {{ $uploadLimits['max_bytes'] }},
            formattedMaxLimit: @js($uploadLimits['formatted_limit']),
            selectedFileName: '',
            selectedFileSize: '',
            selectedFileFormat: '',
            selectedFileError: '',
            localPreviewUrl: '',
            uploading: false,
            uploadProgress: 0,
            uploadStatusText: '',
            uploadErrorText: '',

            setSourceMode(mode) {
                this.sourceMode = mode;
            },

            detectUrlStatus() {
                const raw = (this.url || '').trim();
                if (!raw) {
                    return {
                        state: 'empty',
                        providerLabel: this.sourceMode === 'google_drive' ? 'Google Drive' : 'YouTube',
                        message: 'Paste a secure HTTPS video link to detect its platform automatically.',
                    };
                }
                if (raw.includes('<') || raw.includes('>')) {
                    return {
                        state: 'invalid',
                        providerLabel: 'Invalid Input',
                        message: 'Raw HTML or embed code is not permitted. Paste only the HTTPS video link.',
                    };
                }

                let parsed;
                try {
                    parsed = new URL(raw);
                } catch {
                    return {
                        state: 'invalid',
                        providerLabel: 'Invalid URL',
                        message: 'Please enter a valid video URL starting with https://.',
                    };
                }

                if (parsed.protocol !== 'https:') {
                    return {
                        state: 'invalid',
                        providerLabel: 'HTTPS Required',
                        message: 'Please enter a valid video URL starting with https://.',
                    };
                }

                const host = parsed.hostname.toLowerCase();
                const path = parsed.pathname;

                const ytHosts = ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be', 'www.youtu.be', 'youtube-nocookie.com', 'www.youtube-nocookie.com'];
                if (ytHosts.includes(host)) {
                    const cleanPath = path.replace(/^\/+|\/+$/g, '');
                    let ytId = null;
                    if (host === 'youtu.be' || host === 'www.youtu.be') {
                        const seg = cleanPath.split('/')[0] || '';
                        if (/^[A-Za-z0-9_-]{11}$/.test(seg)) ytId = seg;
                    } else if (cleanPath === 'watch') {
                        const v = parsed.searchParams.get('v') || '';
                        if (/^[A-Za-z0-9_-]{11}$/.test(v.trim())) ytId = v.trim();
                    } else {
                        const m = cleanPath.match(/^(?:embed|shorts)\/([A-Za-z0-9_-]{11})(?:\/.*)?$/);
                        if (m) ytId = m[1];
                    }

                    if (ytId) {
                        return {
                            state: 'valid',
                            provider: 'youtube',
                            providerLabel: 'YouTube (Auto-detected)',
                            message: 'YouTube video detected.',
                        };
                    }

                    return {
                        state: 'invalid',
                        providerLabel: 'Unsupported YouTube Format',
                        message: 'This YouTube link format is unsupported or missing its video ID. Use watch?v=..., youtu.be/..., /embed/..., or /shorts/...',
                    };
                }

                if (host === 'drive.google.com' || host === 'docs.google.com') {
                    if (path.includes('/folders/')) {
                        return {
                            state: 'invalid',
                            providerLabel: 'Folder Link Rejected',
                            message: 'Google Drive folder links are unsupported. Open the specific video file and copy its sharing link.',
                        };
                    }
                    const fileMatch = path.match(/^\/(?:u\/\d+\/)?file\/d\/([A-Za-z0-9_-]{10,120})(?:\/(?:view|preview|edit)?)?$/);
                    const idParam = parsed.searchParams.get('id') || '';
                    const validOpen = (path === '/open' || path === '/uc') && /^[A-Za-z0-9_-]{10,120}$/.test(idParam.trim());
                    if (fileMatch || validOpen) {
                        return {
                            state: 'valid',
                            provider: 'google_drive',
                            providerLabel: 'Google Drive (Auto-detected)',
                            message: 'Google Drive video detected.',
                        };
                    }

                    return {
                        state: 'invalid',
                        providerLabel: 'Unsupported Drive Format',
                        message: 'This Google Drive link format is unsupported. Use .../file/d/FILE_ID/view or .../open?id=FILE_ID.',
                    };
                }

                return {
                    state: 'invalid',
                    providerLabel: 'Unsupported Platform',
                    message: 'This link is not from a supported video platform.',
                };
            },

            formatFileSize(bytes) {
                if (!bytes || bytes <= 0) return '0 B';
                if (bytes >= 1048576) {
                    const mb = bytes / 1048576;
                    return (mb >= 10 ? mb.toFixed(0) : mb.toFixed(1)) + ' MB';
                }
                if (bytes >= 1024) return Math.round(bytes / 1024) + ' KB';
                return bytes + ' B';
            },

            handleVideoSelect(event) {
                const file = event.target.files?.[0];
                this.clearLocalPreview();
                this.selectedFileError = '';
                this.uploadErrorText = '';

                if (!file) {
                    this.selectedFileName = '';
                    this.selectedFileSize = '';
                    this.selectedFileFormat = '';
                    return;
                }

                this.selectedFileName = file.name;
                this.selectedFileSize = this.formatFileSize(file.size);
                const ext = (file.name.split('.').pop() || '').toLowerCase();
                this.selectedFileFormat = ext ? ext.toUpperCase() : (file.type || 'Unknown');

                if (!['mp4', 'webm', 'mov'].includes(ext)) {
                    this.selectedFileError = 'Unsupported format (' + (ext || 'unknown') + '). Please choose an MP4, WebM, or MOV video file.';
                    return;
                }

                if (file.size > this.maxUploadBytes) {
                    this.selectedFileError = 'Selected video (' + this.selectedFileSize + ') exceeds the configured maximum upload size of ' + this.formattedMaxLimit + '. Compress the video or switch to a YouTube/Google Drive link.';
                    return;
                }

                this.localPreviewUrl = URL.createObjectURL(file);
            },

            clearSelectedFile() {
                if (this.$refs.videoFileInput) {
                    this.$refs.videoFileInput.value = '';
                }
                this.clearLocalPreview();
                this.selectedFileName = '';
                this.selectedFileSize = '';
                this.selectedFileFormat = '';
                this.selectedFileError = '';
            },

            clearLocalPreview() {
                if (this.localPreviewUrl) {
                    URL.revokeObjectURL(this.localPreviewUrl);
                    this.localPreviewUrl = '';
                }
            },

            submitForm(event) {
                const file = this.$refs.videoFileInput?.files?.[0];
                if (this.sourceMode === 'upload' && this.selectedFileError) {
                    event.preventDefault();
                    this.uploadErrorText = this.selectedFileError;
                    return;
                }

                // Use XHR upload progress only when actively uploading a video file.
                if (this.sourceMode !== 'upload' || !file || !window.XMLHttpRequest) {
                    return;
                }

                event.preventDefault();
                this.uploading = true;
                this.uploadProgress = 0;
                this.uploadErrorText = '';
                this.uploadStatusText = 'Uploading ' + file.name + '...';

                const form = event.target;
                const formData = new FormData(form);
                const xhr = new XMLHttpRequest();
                xhr.open('POST', form.action, true);
                xhr.setRequestHeader('Accept', 'application/json');
                xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

                xhr.upload.onprogress = (e) => {
                    if (e.lengthComputable && e.total > 0) {
                        this.uploadProgress = Math.round((e.loaded / e.total) * 100);
                        this.uploadStatusText = this.uploadProgress < 100
                            ? 'Uploading video (' + this.uploadProgress + '%)...'
                            : 'Verifying video format and saving...';
                    }
                };

                xhr.onload = () => {
                    this.uploading = false;
                    let payload = null;
                    try {
                        payload = JSON.parse(xhr.responseText || '{}');
                    } catch {
                        payload = null;
                    }

                    if (xhr.status >= 200 && xhr.status < 300 && payload?.redirect) {
                        this.uploadProgress = 100;
                        this.uploadStatusText = payload.message || 'Video uploaded cleanly. Opening preview...';
                        window.location.href = payload.redirect;
                        return;
                    }

                    if (xhr.status === 413) {
                        this.uploadErrorText = 'The server rejected the upload because it exceeded the maximum request size (' + this.formattedMaxLimit + ').';
                        return;
                    }

                    if (payload?.errors) {
                        const firstError = Object.values(payload.errors).flat()[0];
                        this.uploadErrorText = firstError || payload.message || 'Validation failed. Please review your entries.';
                        return;
                    }

                    this.uploadErrorText = payload?.message || 'Unable to complete the upload. Please try again.';
                };

                xhr.onerror = () => {
                    this.uploading = false;
                    this.uploadErrorText = 'Network error during video upload. Please check your connection and try again.';
                };

                xhr.send(formData);
            }
        }"
        @submit="submitForm($event)"
    >
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <input type="hidden" name="source_type" :value="sourceMode === 'upload' ? 'upload' : 'external'">

        {{-- Source Selector --}}
        <fieldset class="border border-rule bg-ivory/35 p-5">
            <legend class="px-2 text-sm font-bold text-forest">1. Choose Video Source *</legend>
            <div class="mt-2 grid gap-3 sm:grid-cols-3" role="radiogroup" aria-label="Video source type">
                <button
                    type="button"
                    role="radio"
                    :aria-checked="(sourceMode === 'youtube').toString()"
                    @click="setSourceMode('youtube')"
                    :class="sourceMode === 'youtube' ? 'border-forest bg-forest text-white shadow-xs' : 'border-rule bg-white text-forest hover:border-forest/50'"
                    class="flex flex-col items-start border p-4 text-left transition-colors"
                >
                    <span class="text-sm font-bold">YouTube Link</span>
                    <span :class="sourceMode === 'youtube' ? 'text-white/80' : 'text-muted'" class="mt-1 text-xs">Watch, Shorts, youtu.be, or embed URLs</span>
                </button>

                <button
                    type="button"
                    role="radio"
                    :aria-checked="(sourceMode === 'google_drive').toString()"
                    @click="setSourceMode('google_drive')"
                    :class="sourceMode === 'google_drive' ? 'border-forest bg-forest text-white shadow-xs' : 'border-rule bg-white text-forest hover:border-forest/50'"
                    class="flex flex-col items-start border p-4 text-left transition-colors"
                >
                    <span class="text-sm font-bold">Google Drive Link</span>
                    <span :class="sourceMode === 'google_drive' ? 'text-white/80' : 'text-muted'" class="mt-1 text-xs">Shared Drive video files (/file/d/...)</span>
                </button>

                <button
                    type="button"
                    role="radio"
                    :aria-checked="(sourceMode === 'upload').toString()"
                    @click="setSourceMode('upload')"
                    :class="sourceMode === 'upload' ? 'border-forest bg-forest text-white shadow-xs' : 'border-rule bg-white text-forest hover:border-forest/50'"
                    class="flex flex-col items-start border p-4 text-left transition-colors"
                >
                    <span class="text-sm font-bold">Upload From Device</span>
                    <span :class="sourceMode === 'upload' ? 'text-white/80' : 'text-muted'" class="mt-1 text-xs">Direct MP4, WebM, or MOV file upload</span>
                </button>
            </div>
        </fieldset>

        {{-- External URL Panel (YouTube / Google Drive) --}}
        <div x-show="sourceMode !== 'upload'" x-cloak class="space-y-4 border border-rule bg-white p-5">
            <div class="grid gap-5 sm:grid-cols-12">
                <div class="sm:col-span-8">
                    <label for="video_url" class="block text-sm font-semibold text-forest">
                        <span x-text="sourceMode === 'google_drive' ? 'Google Drive Video Link (HTTPS) *' : 'YouTube or Google Drive Video Link (HTTPS) *'"></span>
                    </label>
                    <input
                        type="url"
                        id="video_url"
                        name="video_url"
                        x-model="url"
                        :required="sourceMode !== 'upload'"
                        :placeholder="sourceMode === 'google_drive'
                            ? 'https://drive.google.com/file/d/FILE_ID/view?usp=sharing'
                            : 'https://www.youtube.com/watch?v=... or https://youtu.be/...'"
                        class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm"
                    >
                    <p
                        class="mt-1.5 text-xs font-medium"
                        :class="{
                            'text-forest': detectUrlStatus().state === 'valid',
                            'text-[#b42318]': detectUrlStatus().state === 'invalid',
                            'text-muted': detectUrlStatus().state === 'empty',
                        }"
                        x-text="detectUrlStatus().message"
                    ></p>
                </div>

                <div class="sm:col-span-4">
                    <label for="detected_provider" class="block text-sm font-semibold text-forest">Detected Platform</label>
                    <input
                        type="text"
                        id="detected_provider"
                        readonly
                        :value="detectUrlStatus().providerLabel"
                        :class="{
                            'border-[#b42318]/40 bg-[#fef3f2] text-[#7a271a]': detectUrlStatus().state === 'invalid',
                            'border-forest/30 bg-gold-soft/45 text-forest font-semibold': detectUrlStatus().state === 'valid',
                            'border-rule bg-ivory text-muted': detectUrlStatus().state === 'empty',
                        }"
                        class="mt-1.5 min-h-11 w-full border px-3 py-2 text-sm"
                    >
                    <p class="mt-1 text-xs text-muted">Validated server-side on save.</p>
                </div>
            </div>

            {{-- Platform-specific sharing & playback instructions --}}
            <div class="grid gap-4 border-t border-rule pt-4 text-xs leading-relaxed text-muted sm:grid-cols-2">
                <div class="border-l-2 border-gold bg-ivory/60 p-3.5">
                    <p class="font-bold text-forest">Google Drive Sharing Checklist</p>
                    <ol class="mt-1.5 list-decimal space-y-1 pl-4 text-ink">
                        <li>Open the video file in Google Drive and click <strong>Share</strong>.</li>
                        <li>Under <strong>General access</strong>, choose <strong>Anyone with the link</strong>.</li>
                        <li>Keep the role set to <strong>Viewer</strong>, then click <strong>Copy link</strong>.</li>
                    </ol>
                    <p class="mt-1.5 text-muted">Restricted videos cannot play for public visitors. Folder links are rejected.</p>
                </div>

                <div class="border-l-2 border-forest bg-ivory/60 p-3.5">
                    <p class="font-bold text-forest">YouTube Playback Requirements</p>
                    <ul class="mt-1.5 list-disc space-y-1 pl-4 text-ink">
                        <li>Supports <code>youtube.com/watch?v=...</code>, <code>youtu.be/...</code>, <code>/shorts/...</code>, and mobile <code>m.youtube.com</code> links.</li>
                        <li>Ensure <strong>Allow embedding</strong> is enabled in YouTube video settings; otherwise visitors will see an external fallback link instead of inline playback.</li>
                    </ul>
                </div>
            </div>
        </div>

        {{-- Direct Video Upload Panel --}}
        <div x-show="sourceMode === 'upload'" x-cloak class="space-y-4 border border-rule bg-white p-5">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-rule pb-4">
                <div>
                    <label for="video_upload" class="block text-sm font-semibold text-forest">
                        Upload Video File {{ ($isEdit && $video->isUploaded()) ? '(Optional Replacement)' : '*' }}
                    </label>
                    <p class="mt-1 text-xs text-muted">
                        Supported formats: <strong>MP4</strong> (H.264/AAC recommended), <strong>WebM</strong>, and <strong>MOV</strong>. Stored safely in local public media storage.
                    </p>
                </div>
                <div class="border border-rule bg-ivory px-3 py-2 text-xs text-forest">
                    <span class="font-semibold">Max file size: {{ $uploadLimits['formatted_limit'] }}</span>
                    @if ($uploadLimits['php_is_restrictive'])
                        <p class="mt-0.5 text-[11px] text-muted">
                            Limited by PHP server settings (<code>upload_max_filesize={{ $uploadLimits['php_upload_raw'] }}</code>, <code>post_max_size={{ $uploadLimits['php_post_raw'] }}</code>).
                        </p>
                    @else
                        <p class="mt-0.5 text-[11px] text-muted">
                            PHP limits: {{ $uploadLimits['php_upload_raw'] }} / {{ $uploadLimits['php_post_raw'] }}
                        </p>
                    @endif
                </div>
            </div>

            @if ($isEdit && $video->isUploaded() && $video->uploaded_original_filename)
                <div class="flex flex-wrap items-center justify-between gap-3 border border-forest/20 bg-ivory/60 p-3.5 text-xs">
                    <div>
                        <p class="font-semibold text-forest">Currently stored file: {{ $video->uploaded_original_filename }}</p>
                        <p class="text-muted">
                            Type: {{ $video->uploaded_mime_type }}
                            @if ($video->formattedFileSize()) · Size: {{ $video->formattedFileSize() }} @endif
                        </p>
                    </div>
                    <span class="text-muted">Select a new file below only if you want to replace this video.</span>
                </div>
            @endif

            <div>
                <input
                    x-ref="videoFileInput"
                    type="file"
                    id="video_upload"
                    name="video_upload"
                    accept="video/mp4,video/webm,video/quicktime,.mp4,.webm,.mov"
                    @change="handleVideoSelect($event)"
                    class="block w-full border border-dashed border-forest/40 bg-ivory/40 px-4 py-4 text-sm text-forest file:mr-4 file:border-0 file:bg-forest file:px-4 file:py-2 file:text-xs file:font-semibold file:text-white hover:file:bg-forest-deep"
                >
            </div>

            {{-- Selected file summary + replace/clear before upload --}}
            <div x-show="selectedFileName" x-cloak class="border border-rule bg-ivory/50 p-4 text-xs">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="space-y-0.5">
                        <p class="font-semibold text-forest">Selected file: <span x-text="selectedFileName"></span></p>
                        <p class="text-muted">
                            Format: <strong x-text="selectedFileFormat"></strong> · Size: <strong x-text="selectedFileSize"></strong>
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="clearSelectedFile()"
                        class="border border-rule bg-white px-3 py-1.5 text-xs font-semibold text-ink hover:border-forest"
                    >
                        Replace / Clear Selection
                    </button>
                </div>

                <p x-show="selectedFileError" x-text="selectedFileError" class="mt-2 font-semibold text-[#b42318]"></p>

                <div x-show="localPreviewUrl && !selectedFileError" class="mt-4 max-w-xl">
                    <p class="mb-1.5 font-semibold text-forest">Local Pre-Upload Preview</p>
                    <video
                        controls
                        playsinline
                        width="1280"
                        height="720"
                        preload="metadata"
                        :src="localPreviewUrl"
                        class="aspect-video w-full border border-rule bg-forest-deep object-contain"
                    ></video>
                </div>
            </div>

            {{-- Progress indicator when uploading --}}
            <div x-show="uploading || uploadStatusText || uploadErrorText" x-cloak class="space-y-2 border border-rule bg-ivory p-4">
                <div x-show="uploading">
                    <label for="video-upload-progress" class="mb-1.5 block text-xs font-semibold text-forest">Upload progress</label>
                    <progress
                        id="video-upload-progress"
                        max="100"
                        :value="uploadProgress"
                        class="h-2.5 w-full accent-forest"
                    ></progress>
                </div>
                <p role="status" aria-live="polite" x-show="uploadStatusText && !uploadErrorText" x-text="uploadStatusText" class="text-xs font-semibold text-forest"></p>
                <p role="alert" x-show="uploadErrorText" x-text="uploadErrorText" class="text-xs font-semibold text-[#b42318]"></p>
            </div>
        </div>

        {{-- Core Video Metadata & Dates --}}
        <div class="grid gap-6 sm:grid-cols-12">
            <div class="sm:col-span-5">
                <label for="title" class="block text-sm font-semibold text-forest">Video Title *</label>
                <input type="text" id="title" name="title" value="{{ old('title', $video->title) }}" required class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
            </div>

            <div class="sm:col-span-3">
                <label for="intervention_date" class="block text-sm font-semibold text-forest">Intervention Date</label>
                <input
                    type="date"
                    id="intervention_date"
                    name="intervention_date"
                    value="{{ old('intervention_date', $video->intervention_date?->toDateString()) }}"
                    class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm"
                >
                <p class="mt-1 text-xs text-muted">Optional exact outreach date (past or upcoming).</p>
            </div>

            <div class="sm:col-span-2">
                <label for="intervention_year" class="block text-sm font-semibold text-forest">Year (Optional)</label>
                <input
                    type="number"
                    id="intervention_year"
                    name="intervention_year"
                    value="{{ old('intervention_year', $video->intervention_year) }}"
                    min="1900"
                    max="2200"
                    placeholder="Auto from date"
                    class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm"
                >
            </div>

            <div class="sm:col-span-2">
                <label for="sort_order" class="block text-sm font-semibold text-forest">Display Order *</label>
                <input type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', $video->sort_order) }}" min="0" required class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
            </div>
        </div>

        <div>
            <label for="description" class="block text-sm font-semibold text-forest">Description</label>
            <textarea id="description" name="description" rows="3" class="mt-1.5 w-full border border-rule px-3 py-2 text-sm">{{ old('description', $video->description) }}</textarea>
        </div>

        {{-- Associations (all optional) --}}
        <div class="grid gap-6 sm:grid-cols-3">
            <div>
                <label for="programme_id" class="block text-sm font-semibold text-forest">Associated Programme (Optional)</label>
                <select id="programme_id" name="programme_id" class="mt-1.5 min-h-11 w-full border border-rule bg-white px-3 py-2 text-sm">
                    <option value="">-- None --</option>
                    @foreach ($programmes as $programme)
                        <option value="{{ $programme->id }}" @selected((string) old('programme_id', $video->programme_id) === (string) $programme->id)>
                            {{ $programme->title }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="impact_record_id" class="block text-sm font-semibold text-forest">Associated Impact Record (Optional)</label>
                <select id="impact_record_id" name="impact_record_id" class="mt-1.5 min-h-11 w-full border border-rule bg-white px-3 py-2 text-sm">
                    <option value="">-- None --</option>
                    @foreach ($impactRecords as $impactRecord)
                        <option value="{{ $impactRecord->id }}" @selected((string) old('impact_record_id', $video->impact_record_id) === (string) $impactRecord->id)>
                            {{ $impactRecord->year ? $impactRecord->year.' — ' : '' }}{{ $impactRecord->title }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="story_id" class="block text-sm font-semibold text-forest">Associated Story (Optional)</label>
                <select id="story_id" name="story_id" class="mt-1.5 min-h-11 w-full border border-rule bg-white px-3 py-2 text-sm">
                    <option value="">-- None --</option>
                    @foreach ($stories as $story)
                        <option value="{{ $story->id }}" @selected((string) old('story_id', $video->story_id) === (string) $story->id)>
                            {{ $story->title }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- Display Locations --}}
        <fieldset class="border border-rule p-5">
            <legend class="px-2 text-sm font-semibold text-forest">Public Display Locations</legend>
            <p class="mb-3 text-xs text-muted">
                Choose only the pages where this published video should appear. Individual programme and story pages display only videos associated with that specific programme or story.
            </p>
            <div class="grid gap-3 sm:grid-cols-2">
                @foreach ($locations as $column => $label)
                    <label class="inline-flex items-start gap-2.5 text-sm text-ink">
                        <input
                            type="checkbox"
                            name="{{ $column }}"
                            value="1"
                            @checked(old($column, $video->{$column}))
                            class="mt-0.5 h-4 w-4 accent-forest"
                        >
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
            </div>
        </fieldset>

        {{-- Optional Custom Thumbnail --}}
        @include('admin.partials.media-picker', [
            'mediaItems' => $mediaItems,
            'selectedId' => $video->thumbnail_media_id,
            'fieldName' => 'thumbnail_media_id',
            'label' => 'Optional Custom Thumbnail / Poster Image (used for Google Drive, Uploaded Videos, or to override YouTube thumbnails)',
        ])

        <div class="grid gap-6 border-t border-rule pt-6 sm:grid-cols-2">
            <div>
                <label for="status" class="block text-sm font-semibold text-forest">Publication Status *</label>
                <select id="status" name="status" required class="mt-1.5 min-h-11 w-full border border-rule bg-white px-3 py-2 text-sm">
                    <option value="draft" @selected(old('status', $video->status) === 'draft')>Draft (Hidden from public website)</option>
                    <option value="published" @selected(old('status', $video->status) === 'published')>Published</option>
                </select>
            </div>

            <div class="flex items-end pb-2">
                <label class="inline-flex items-center gap-2.5 text-sm font-semibold text-forest">
                    <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $video->is_featured)) class="h-4 w-4 accent-forest">
                    <span>Feature this video</span>
                </label>
            </div>
        </div>

        <div class="border-t border-rule pt-6 text-right">
            <button
                type="submit"
                :disabled="uploading"
                class="bg-forest px-6 py-3 text-sm font-semibold text-white hover:bg-forest-deep disabled:cursor-not-allowed disabled:opacity-60"
            >
                <span x-text="uploading ? 'Uploading Video...' : @js($isEdit ? 'Save Video Changes' : 'Save Video')"></span>
            </button>
        </div>
    </form>
@endsection

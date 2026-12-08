@props([
    'name' => 'image',
    'directory' => 'uploads',
    'multiple' => false,
    'variants' => false,
    'maxFiles' => 1,
    'maxSizeMb' => 30,
    'existingImages' => [],
    'label' => 'Unggah Foto',
    'hint' => 'Format JPG, PNG, WEBP, GIF, AVIF (hingga 30 MB). Otomatis dikompres ke WebP agar cepat & anti gagal.',
    'compress' => true,
    'maxWidth' => 1920,
    'quality' => 0.84,
    'targetMaxKb' => 800,
])

<div x-data="imageUploader({
        name: '{{ $name }}',
        directory: '{{ $directory }}',
        multiple: {{ $multiple ? 'true' : 'false' }},
        variants: {{ $variants ? 'true' : 'false' }},
        maxFiles: {{ (int) $maxFiles }},
        maxSizeMb: {{ max((int) $maxSizeMb, 30) }},
        compress: {{ $compress ? 'true' : 'false' }},
        maxWidth: {{ (int) $maxWidth }},
        quality: {{ (float) $quality }},
        targetMaxKb: {{ (int) $targetMaxKb }},
        uploadUrl: '{{ route('admin.upload.image') }}',
        csrfToken: '{{ csrf_token() }}'
    })"
    class="w-full">

    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
        <label class="block text-sm font-semibold text-gray-800">{{ $label }}</label>
        <span class="inline-flex items-center gap-1 text-[11px] font-medium text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-full border border-emerald-100">
            <svg class="w-3 h-3 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
            Auto Kompres WebP &amp; Anti Gagal
        </span>
    </div>

    {{-- Inline Validation / Queue Alert --}}
    <div x-show="notice" x-cloak
         :class="noticeType === 'error' ? 'bg-red-50 border-red-200 text-red-700' : 'bg-amber-50 border-amber-200 text-amber-800'"
         class="mb-3 p-3 rounded-xl border text-xs flex items-start justify-between gap-2">
        <span class="leading-relaxed break-words min-w-0" x-text="notice"></span>
        <button type="button" @click="notice = ''" class="shrink-0 opacity-70 hover:opacity-100 px-1" aria-label="Tutup pesan">✕</button>
    </div>

    {{-- Drag & Drop Zone --}}
    <div
        @dragover.prevent="isDragging = true"
        @dragleave.prevent="isDragging = false"
        @drop.prevent="handleDrop($event)"
        :class="{
            'border-primary-500 bg-primary-50/70 ring-4 ring-primary-100 scale-[1.01] shadow-md': isDragging,
            'border-gray-300 bg-white hover:bg-gray-50/80 hover:border-primary-400': !isDragging
        }"
        class="relative border-2 border-dashed rounded-2xl p-5 sm:p-7 text-center transition-all duration-200 cursor-pointer flex flex-col items-center justify-center min-h-[164px] shadow-xs group"
        @click="$refs.fileInput.click()">

        <input type="file" x-ref="fileInput" class="hidden"
               accept="image/jpeg,image/png,image/webp,image/gif,image/avif,image/bmp,image/*"
               {{ $multiple ? 'multiple' : '' }}
               @change="handleFileSelect($event)">

        <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-primary-50 to-primary-100/80 border border-primary-200/60 flex items-center justify-center text-primary-600 mb-3 group-hover:scale-105 transition-all duration-200 pointer-events-none">
            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
            </svg>
        </div>

        <p class="text-sm font-semibold text-gray-800 pointer-events-none">
            <span class="text-primary-600">Pilih file foto</span> atau tarik &amp; lepaskan ke sini
        </p>
        <p class="text-xs text-gray-500 mt-1 leading-relaxed pointer-events-none">{{ $hint }}</p>

        <div class="mt-3.5 flex flex-wrap items-center justify-center gap-1.5 pointer-events-none">
            <span class="inline-flex items-center text-[11px] font-medium text-gray-600 bg-gray-100 px-2.5 py-0.5 rounded-full">
                Auto Kompres &lt; 800 KB
            </span>
            <span class="inline-flex items-center text-[11px] font-medium text-gray-600 bg-gray-100 px-2.5 py-0.5 rounded-full">
                Auto Retry Jaringan
            </span>
            <span class="inline-flex items-center text-[11px] font-medium text-gray-600 bg-gray-100 px-2.5 py-0.5 rounded-full">
                Siap Tampil WebP
            </span>
        </div>
    </div>

    {{-- File List & Upload Cards --}}
    <div class="mt-4 space-y-3" x-show="files.length > 0" x-cloak>
        <template x-for="(file, index) in files" :key="file.id">
            <div class="bg-white border border-gray-200 rounded-xl p-3.5 sm:p-4 shadow-xs relative overflow-hidden transition-all duration-200">
                <div class="flex items-start gap-3 sm:gap-4">
                    {{-- Thumbnail Preview --}}
                    <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-lg bg-gray-100 shrink-0 overflow-hidden relative border border-gray-200 shadow-inner">
                        <img :src="file.preview" class="w-full h-full object-cover" alt="">

                        <div x-show="['queued', 'compressing', 'uploading', 'processing'].includes(file.status)"
                             class="absolute inset-0 bg-black/50 backdrop-blur-[1px] flex items-center justify-center">
                            <svg class="animate-spin w-6 h-6 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </div>

                        <div x-show="file.status === 'success'" class="absolute bottom-1 right-1 bg-green-500 text-white rounded-full p-0.5 shadow">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                        </div>
                    </div>

                    {{-- Info, Metrics & Actions --}}
                    <div class="flex-1 min-w-0">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-gray-900 truncate" x-text="file.name"></p>
                                <p class="text-xs text-gray-500 mt-0.5">
                                    Asli: <span class="font-medium text-gray-700" x-text="formatBytes(file.originalSize)"></span>
                                    <template x-if="file.compressedSize > 0 && file.compressedSize < file.originalSize">
                                        <span>
                                            → <span class="font-medium text-emerald-700" x-text="formatBytes(file.compressedSize)"></span>
                                        </span>
                                    </template>
                                </p>
                            </div>

                            <button type="button" @click.stop="removeFile(index)"
                                    class="min-w-[36px] min-h-[36px] inline-flex items-center justify-center text-gray-400 hover:text-red-500 hover:bg-red-50 active:bg-red-100 transition rounded-lg focus:outline-none shrink-0"
                                    title="Hapus foto ini" aria-label="Hapus foto ini">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </div>

                        {{-- Status: Queued --}}
                        <div x-show="file.status === 'queued'" class="mt-2 text-xs text-gray-600 bg-gray-50 px-2.5 py-1 rounded-md border border-gray-200 inline-flex items-center gap-1.5">
                            <span>Menunggu giliran unggah...</span>
                        </div>

                        {{-- Status: Compressing --}}
                        <div x-show="file.status === 'compressing'" class="mt-2.5 flex items-center gap-2 text-xs font-medium text-amber-700 bg-amber-50 px-2.5 py-1.5 rounded-md border border-amber-100">
                            <svg class="animate-spin w-3.5 h-3.5 text-amber-600 shrink-0" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                            <span>Mengompres otomatis ke WebP...</span>
                        </div>

                        {{-- Progress Bar --}}
                        <div x-show="file.status === 'uploading' || file.status === 'processing'" class="mt-2.5">
                            <div class="flex items-center justify-between text-xs text-gray-600 mb-1">
                                <span class="font-medium text-primary-700" x-show="file.status === 'uploading'" x-text="file.retryCount > 0 ? `Mengunggah ulang (percobaan ${file.retryCount + 1})...` : 'Mengunggah ke server...'"></span>
                                <span class="font-medium text-amber-700 animate-pulse" x-show="file.status === 'processing'">Menyimpan &amp; membuat varian WebP...</span>
                                <span class="font-bold text-primary-700" x-text="`${file.progress}%`"></span>
                            </div>
                            <div class="w-full bg-gray-100 rounded-full h-2 overflow-hidden shadow-inner">
                                <div class="bg-gradient-to-r from-primary-500 to-emerald-500 h-2 rounded-full transition-all duration-150 ease-out"
                                     :style="`width: ${file.progress}%`"></div>
                            </div>
                            <div class="flex justify-between items-center text-[11px] text-gray-500 mt-1">
                                <span x-text="`${formatBytes(file.loadedBytes)} / ${formatBytes(file.totalBytes)}`"></span>
                                <span class="text-primary-600 font-medium">Realtime</span>
                            </div>
                        </div>

                        {{-- Status: Success --}}
                        <div x-show="file.status === 'success'" class="mt-2.5 flex flex-wrap items-center gap-1.5">
                            <span class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-800 bg-emerald-50 px-2.5 py-1 rounded-md border border-emerald-200">
                                <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                Siap Disimpan
                            </span>
                            <span class="inline-flex items-center text-xs font-medium text-gray-700 bg-gray-100 px-2.5 py-1 rounded-md">
                                Hasil: <strong class="ml-1 text-gray-900" x-text="file.sizeFormatted || formatBytes(file.compressedSize)"></strong>
                            </span>
                            <template x-if="file.savingsPercent > 0">
                                <span class="inline-flex items-center text-xs font-semibold text-emerald-700 bg-emerald-100/70 px-2 py-0.5 rounded">
                                    Hemat <span class="ml-0.5" x-text="file.savingsPercent"></span>%
                                </span>
                            </template>
                        </div>

                        {{-- Status: Error --}}
                        <div x-show="file.status === 'error'" class="mt-2.5 p-2.5 bg-red-50 border border-red-200 rounded-lg text-xs text-red-700 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div class="flex items-start gap-1.5 min-w-0">
                                <svg class="w-4 h-4 text-red-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span class="break-words leading-relaxed" x-text="file.error || 'Gagal mengunggah foto.'"></span>
                            </div>
                            <button type="button" @click.stop="retryFile(file)"
                                    class="min-h-[36px] px-3 py-1.5 rounded-lg bg-red-600 text-white text-xs font-semibold hover:bg-red-700 active:scale-[0.98] transition shrink-0">
                                Coba Lagi
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Hidden input for form submission --}}
                <template x-if="file.status === 'success' && file.path">
                    <input type="hidden" :name="multiple ? `${name}[]` : name" :value="file.path">
                </template>
            </div>
        </template>
    </div>
</div>

@once
<script>
/**
 * Shared Adaptive Client-Side Image Compressor (Anti-413 & WebP Ready)
 * Guarantees uploaded files stay compact (default <= 800 KB) while preserving crisp web quality.
 */
window.pksCompressImage = async function (file, options = {}) {
    const initialMaxWidth = options.maxWidth || 1920;
    const initialQuality = options.quality || 0.84;
    const targetMaxBytes = options.targetMaxBytes || (800 * 1024); // Safe below Nginx 1MB default & PHP 2MB

    const loadSource = async () => {
        if (typeof createImageBitmap === 'function') {
            try {
                const bitmap = await createImageBitmap(file);
                return {
                    source: bitmap,
                    width: bitmap.width,
                    height: bitmap.height,
                    cleanup: () => bitmap.close && bitmap.close(),
                };
            } catch (_) {
                // Fallback to HTMLImageElement below
            }
        }

        return new Promise((resolve, reject) => {
            const img = new Image();
            const objectUrl = URL.createObjectURL(file);
            img.onload = () => resolve({
                source: img,
                width: img.naturalWidth || img.width,
                height: img.naturalHeight || img.height,
                cleanup: () => URL.revokeObjectURL(objectUrl),
            });
            img.onerror = (err) => {
                URL.revokeObjectURL(objectUrl);
                reject(err);
            };
            img.src = objectUrl;
        });
    };

    const canvasToBlob = (canvas, mime, quality) => new Promise((resolve) => {
        canvas.toBlob((blob) => resolve(blob), mime, quality);
    });

    const encodeCanvas = async (canvas, quality) => {
        // Verify browser genuinely outputs image/webp (Safari older versions silently return image/png)
        const webpBlob = await canvasToBlob(canvas, 'image/webp', quality);
        if (webpBlob && webpBlob.type === 'image/webp' && webpBlob.size > 0) {
            return { blob: webpBlob, mime: 'image/webp', ext: '.webp' };
        }

        const jpegBlob = await canvasToBlob(canvas, 'image/jpeg', quality);
        if (jpegBlob && jpegBlob.size > 0) {
            return { blob: jpegBlob, mime: 'image/jpeg', ext: '.jpg' };
        }

        return null;
    };

    const loaded = await loadSource();
    try {
        const srcW = loaded.width;
        const srcH = loaded.height;
        if (!srcW || !srcH) {
            throw new Error('Dimensi gambar tidak terbaca.');
        }

        const dimensionSteps = Array.from(new Set([
            initialMaxWidth,
            Math.min(initialMaxWidth, 1600),
            1280,
            1024,
            800,
        ])).filter((d) => d > 0);

        const qualityStepsFirst = [initialQuality, 0.76, 0.68, 0.60, 0.52];
        const qualityStepsFallback = [0.72, 0.62, 0.52];

        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d', { alpha: true });

        let best = null;

        for (let dIdx = 0; dIdx < dimensionSteps.length; dIdx++) {
            const maxDim = dimensionSteps[dIdx];
            let width = srcW;
            let height = srcH;

            if (width > maxDim || height > maxDim) {
                if (width >= height) {
                    height = Math.max(1, Math.round((height * maxDim) / width));
                    width = maxDim;
                } else {
                    width = Math.max(1, Math.round((width * maxDim) / height));
                    height = maxDim;
                }
            }

            canvas.width = width;
            canvas.height = height;
            ctx.clearRect(0, 0, width, height);
            ctx.imageSmoothingEnabled = true;
            ctx.imageSmoothingQuality = 'high';
            ctx.drawImage(loaded.source, 0, 0, width, height);

            const qualities = dIdx === 0 ? qualityStepsFirst : qualityStepsFallback;
            for (const q of qualities) {
                const candidate = await encodeCanvas(canvas, q);
                if (!candidate) continue;

                if (!best || candidate.blob.size < best.blob.size) {
                    best = { ...candidate, width, height };
                }

                if (candidate.blob.size <= targetMaxBytes) {
                    best = { ...candidate, width, height };
                    break;
                }
            }

            if (best && best.blob.size <= targetMaxBytes) {
                break;
            }
        }

        // Release canvas backing store memory
        canvas.width = 0;
        canvas.height = 0;

        if (!best) {
            throw new Error('Kompresi browser tidak menghasilkan file.');
        }

        const cleanBase = (file.name || 'foto').replace(/\.[^.]+$/, '');
        const compressedFile = new File([best.blob], cleanBase + best.ext, {
            type: best.mime,
            lastModified: Date.now(),
        });

        return {
            file: compressedFile,
            mime: best.mime,
            width: best.width,
            height: best.height,
        };
    } finally {
        loaded.cleanup();
    }
};

window.pksIsAcceptedImageFile = function (file) {
    if (!file) return false;
    const type = (file.type || '').toLowerCase();
    if (type.startsWith('image/')) return true;
    const name = (file.name || '').toLowerCase();
    return /\.(jpe?g|png|webp|gif|avif|bmp|heic|heif)$/i.test(name);
};

window.pksGetCsrfToken = function (fallbackToken) {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return (meta && meta.getAttribute('content')) ? meta.getAttribute('content') : fallbackToken;
};

document.addEventListener('alpine:init', () => {
    Alpine.data('imageUploader', (config) => ({
        isDragging: false,
        files: [],
        activeUploads: 0,
        maxConcurrent: 2,
        notice: '',
        noticeType: 'warning',
        name: config.name,
        multiple: config.multiple,

        init() {
            const parentForm = this.$el.closest('form');
            if (parentForm && !parentForm.dataset.pksUploadGuardBound) {
                parentForm.dataset.pksUploadGuardBound = '1';
                parentForm.addEventListener('submit', (e) => {
                    const busyUploaders = parentForm.querySelectorAll('[data-pks-uploading="true"]');
                    if (busyUploaders.length > 0) {
                        e.preventDefault();
                        e.stopImmediatePropagation();
                        this.showNotice('Mohon tunggu sampai proses kompresi & unggah foto selesai sebelum menyimpan.', 'warning');
                    }
                }, true);
            }
            this.$watch('files', () => this.syncBusyFlag(), { deep: true });
        },

        syncBusyFlag() {
            const isBusy = this.files.some((f) => ['queued', 'compressing', 'uploading', 'processing'].includes(f.status));
            this.$el.dataset.pksUploading = isBusy ? 'true' : 'false';
        },

        showNotice(message, type = 'warning') {
            this.notice = message;
            this.noticeType = type;
        },

        formatBytes(bytes, decimals = 1) {
            if (!bytes || bytes <= 0) return '0 B';
            const k = 1024;
            const dm = decimals < 0 ? 0 : decimals;
            const sizes = ['B', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
        },

        handleFileSelect(event) {
            this.processFiles(event.target.files);
            event.target.value = '';
        },

        handleDrop(event) {
            this.isDragging = false;
            this.processFiles(event.dataTransfer.files);
        },

        processFiles(fileList) {
            if (!fileList || fileList.length === 0) return;
            this.notice = '';

            let newFiles = Array.from(fileList);

            if (!config.multiple && newFiles.length > 1) {
                this.showNotice('Hanya dapat memilih satu foto. Menggunakan foto pertama yang dipilih.', 'warning');
                newFiles = [newFiles[0]];
            }

            if (config.multiple && config.maxFiles > 0) {
                const remaining = config.maxFiles - this.files.length;
                if (remaining <= 0) {
                    this.showNotice(`Maksimal ${config.maxFiles} foto diperbolehkan.`, 'error');
                    return;
                }
                if (newFiles.length > remaining) {
                    this.showNotice(`Maksimal ${config.maxFiles} foto. Hanya ${remaining} foto pertama yang diproses.`, 'warning');
                    newFiles = newFiles.slice(0, remaining);
                }
            }

            if (!config.multiple) {
                this.files.forEach((f) => {
                    if (f.preview) URL.revokeObjectURL(f.preview);
                });
                this.files = [];
            }

            const maxLocalBytes = config.maxSizeMb * 1024 * 1024;

            for (const file of newFiles) {
                if (!window.pksIsAcceptedImageFile(file)) {
                    this.showNotice(`File "${file.name}" bukan format gambar yang didukung.`, 'error');
                    continue;
                }

                if (file.size > maxLocalBytes) {
                    this.showNotice(`Foto "${file.name}" terlalu besar (${this.formatBytes(file.size)}). Maksimal ${config.maxSizeMb} MB.`, 'error');
                    continue;
                }

                const id = Math.random().toString(36).substring(2, 10);
                const preview = URL.createObjectURL(file);

                this.files.push({
                    id,
                    file,
                    processedFile: null,
                    name: file.name,
                    preview,
                    status: 'queued',
                    progress: 0,
                    loadedBytes: 0,
                    totalBytes: file.size,
                    originalSize: file.size,
                    compressedSize: 0,
                    savingsPercent: 0,
                    sizeFormatted: null,
                    path: null,
                    error: null,
                    retryCount: 0,
                    targetMaxBytes: (config.targetMaxKb || 800) * 1024,
                });
            }

            this.pumpQueue();
        },

        pumpQueue() {
            while (this.activeUploads < this.maxConcurrent) {
                const next = this.files.find((f) => f.status === 'queued');
                if (!next) break;
                this.activeUploads++;
                this.runPipeline(next).finally(() => {
                    this.activeUploads = Math.max(0, this.activeUploads - 1);
                    this.pumpQueue();
                });
            }
        },

        async runPipeline(fileObj) {
            fileObj.error = null;
            let uploadTarget = fileObj.file;

            if (config.compress) {
                fileObj.status = 'compressing';
                try {
                    const result = await window.pksCompressImage(fileObj.file, {
                        maxWidth: config.maxWidth || 1920,
                        quality: config.quality || 0.84,
                        targetMaxBytes: fileObj.targetMaxBytes,
                    });

                    // Always prefer compressed WebP/JPEG when smaller OR when original exceeds targetMaxBytes OR non-web format
                    const mustUseCompressed =
                        result.file.size < fileObj.originalSize ||
                        fileObj.originalSize > fileObj.targetMaxBytes ||
                        !['image/jpeg', 'image/png', 'image/webp'].includes((fileObj.file.type || '').toLowerCase());

                    if (mustUseCompressed) {
                        uploadTarget = result.file;
                        fileObj.compressedSize = uploadTarget.size;
                        fileObj.totalBytes = uploadTarget.size;
                        if (fileObj.originalSize > 0 && uploadTarget.size < fileObj.originalSize) {
                            fileObj.savingsPercent = Math.round(((fileObj.originalSize - uploadTarget.size) / fileObj.originalSize) * 100);
                        }
                    }
                } catch (e) {
                    console.warn('Client-side compression fallback:', e);
                    if (fileObj.originalSize > fileObj.targetMaxBytes) {
                        fileObj.status = 'error';
                        fileObj.error = 'Format foto ini tidak dapat dibaca browser (misalnya HEIC). Konversi ke JPG/PNG atau pilih foto lain.';
                        return;
                    }
                }
            }

            fileObj.processedFile = uploadTarget;
            await this.uploadWithRetry(fileObj);
        },

        async uploadWithRetry(fileObj) {
            const maxRetries = 2;

            for (let attempt = 0; attempt <= maxRetries; attempt++) {
                // Stop if user deleted the file while retrying
                if (!this.files.some((f) => f.id === fileObj.id)) return;

                fileObj.retryCount = attempt;
                const result = await this.sendXhr(fileObj);

                if (result.ok) {
                    return;
                }

                // Auto-recover from HTTP 413 by re-compressing aggressively to 400 KB
                if (result.status === 413 && attempt < maxRetries && config.compress) {
                    fileObj.targetMaxBytes = Math.min(fileObj.targetMaxBytes, 400 * 1024);
                    fileObj.status = 'compressing';
                    try {
                        const tighter = await window.pksCompressImage(fileObj.file, {
                            maxWidth: 1280,
                            quality: 0.72,
                            targetMaxBytes: fileObj.targetMaxBytes,
                        });
                        fileObj.processedFile = tighter.file;
                        fileObj.compressedSize = tighter.file.size;
                        fileObj.totalBytes = tighter.file.size;
                    } catch (_) {
                        // Continue to fail gracefully
                    }
                    continue;
                }

                if (result.retryable && attempt < maxRetries) {
                    const delayMs = 1000 * (attempt + 1);
                    await new Promise((r) => setTimeout(r, delayMs));
                    continue;
                }

                fileObj.status = 'error';
                fileObj.error = result.message;
                return;
            }
        },

        sendXhr(fileObj) {
            return new Promise((resolve) => {
                fileObj.status = 'uploading';
                fileObj.progress = 0;
                fileObj.error = null;

                const fileToSend = fileObj.processedFile || fileObj.file;
                const formData = new FormData();
                formData.append('file', fileToSend);
                formData.append('directory', config.directory);
                formData.append('client_original_size', String(fileObj.originalSize || fileToSend.size));
                if (config.variants) {
                    formData.append('variants', '1');
                }

                const xhr = new XMLHttpRequest();
                xhr.open('POST', config.uploadUrl, true);
                xhr.timeout = 45000;
                xhr.setRequestHeader('X-CSRF-TOKEN', window.pksGetCsrfToken(config.csrfToken));
                xhr.setRequestHeader('Accept', 'application/json');

                xhr.upload.onprogress = (event) => {
                    if (event.lengthComputable) {
                        fileObj.loadedBytes = event.loaded;
                        fileObj.totalBytes = event.total;
                        fileObj.progress = Math.min(100, Math.round((event.loaded / event.total) * 100));
                        if (fileObj.progress >= 100) {
                            fileObj.status = 'processing';
                        }
                    }
                };

                xhr.onload = () => {
                    if (xhr.status >= 200 && xhr.status < 300) {
                        try {
                            const response = JSON.parse(xhr.responseText);
                            if (response.success) {
                                fileObj.status = 'success';
                                fileObj.progress = 100;
                                fileObj.path = config.variants ? JSON.stringify(response.paths) : response.path;
                                if (response.size_formatted) {
                                    fileObj.sizeFormatted = response.size_formatted;
                                }
                                if (response.savings_percent !== undefined) {
                                    fileObj.savingsPercent = response.savings_percent;
                                }
                                this.$dispatch('image-uploaded', {
                                    name: config.name,
                                    path: fileObj.path,
                                    url: response.url || null,
                                });
                                resolve({ ok: true, status: xhr.status });
                                return;
                            }
                            resolve({ ok: false, retryable: false, status: xhr.status, message: response.message || 'Gagal mengunggah foto.' });
                        } catch (_) {
                            resolve({ ok: false, retryable: true, status: xhr.status, message: 'Respons server tidak valid. Silakan coba lagi.' });
                        }
                        return;
                    }

                    if (xhr.status === 413) {
                        resolve({ ok: false, retryable: true, status: 413, message: 'Ukuran foto melebihi batas server. Klik Coba Lagi untuk kompresi lebih kecil.' });
                        return;
                    }

                    if (xhr.status === 419) {
                        resolve({ ok: false, retryable: false, status: 419, message: 'Sesi halaman kedaluwarsa. Muat ulang halaman lalu unggah kembali.' });
                        return;
                    }

                    if (xhr.status === 401 || xhr.status === 403) {
                        resolve({ ok: false, retryable: false, status: xhr.status, message: 'Sesi admin berakhir. Silakan masuk ulang.' });
                        return;
                    }

                    let message = `Gagal mengunggah (Error ${xhr.status}).`;
                    try {
                        const response = JSON.parse(xhr.responseText);
                        message = response.message || (response.errors?.file ? response.errors.file[0] : message);
                    } catch (_) {}

                    const retryable = xhr.status >= 500 || xhr.status === 429 || xhr.status === 408;
                    resolve({ ok: false, retryable, status: xhr.status, message });
                };

                xhr.ontimeout = () => {
                    resolve({ ok: false, retryable: true, status: 408, message: 'Waktu unggah habis karena koneksi lambat. Silakan coba lagi.' });
                };

                xhr.onerror = () => {
                    resolve({ ok: false, retryable: true, status: 0, message: 'Koneksi jaringan terputus saat mengunggah foto.' });
                };

                xhr.send(formData);
            });
        },

        retryFile(fileObj) {
            fileObj.retryCount = 0;
            fileObj.targetMaxBytes = Math.min(fileObj.targetMaxBytes, 500 * 1024);
            fileObj.status = 'queued';
            fileObj.error = null;
            this.pumpQueue();
        },

        removeFile(index) {
            const file = this.files[index];
            if (file && file.preview) {
                URL.revokeObjectURL(file.preview);
            }
            this.files.splice(index, 1);
            this.syncBusyFlag();
        },
    }));
});
</script>
@endonce
